<?php

namespace App\Services\Product;

use Illuminate\Database\Eloquent\Builder;

class ProductSearchBuilder
{
    private function tokenizeSearchQuery(string $rawQuery): array
    {
        $trimmed = trim($rawQuery);
        if ($trimmed === '') {
            return [];
        }

        $spaced = preg_replace('/(^|\s)(dr|د)\.\s*/iu', '$1$2. ', $trimmed) ?? $trimmed;
        $tokens = preg_split('/\s+/u', trim($spaced), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $tokens), fn ($t) => $t !== '')));
    }

    private function isDoctorHonorific(string $token): bool
    {
        $lower = mb_strtolower(trim($token));

        return in_array($lower, ['dr', 'dr.', 'doctor', 'د.', 'د', 'دكتور', 'الدكتور'], true);
    }

    private function normalizeCompactSearchValue(string $value): string
    {
        return mb_strtolower(str_replace(['.', '-', ' '], '', trim($value)));
    }

    private function normalizeArabicAlef(string $value): string
    {
        return str_replace(['أ', 'إ', 'آ'], 'ا', $value);
    }

    /**
     * Build a cross-driver (SQLite & MySQL) word-boundary WHERE clause for "Dr." / "دكتور".
     */
    private function buildDoctorBoundarySql(string $column): array
    {
        $sql = '('
            . "LOWER({$column}) = ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "LOWER({$column}) LIKE ? OR "
            . "{$column} LIKE ? OR "
            . "{$column} LIKE ? OR "
            . "{$column} LIKE ?"
            . ')';

        $bindings = [
            'dr',
            'dr %',
            'dr.%',
            'dr-%',
            '% dr %',
            '% dr.%',
            '% dr-%',
            '% dr',
            '%(dr.%',
            '%(dr %',
            'doctor%',
            '% doctor%',
            '%دكتور%',
            'د.%',
            '% د.%',
        ];

        return [$sql, $bindings];
    }

    /**
     * Build a cross-driver SQL predicate matching a normal token against a column (including alef normalization and optional dot/dash/space compaction).
     */
    private function buildGeneralTokenColumnSql(string $column, string $token, bool $includeCompact): array
    {
        $clauses = ["{$column} LIKE ?"];
        $bindings = ["%{$token}%"];

        $alefNorm = $this->normalizeArabicAlef($token);
        if (preg_match('/[اأإآ]/u', $token)) {
            $clauses[] = "REPLACE(REPLACE(REPLACE({$column}, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE ?";
            $bindings[] = "%{$alefNorm}%";
        }

        $compact = $this->normalizeCompactSearchValue($token);
        if ($includeCompact && mb_strlen($compact) >= 3 && !$this->isDoctorHonorific($compact)) {
            $clauses[] = "LOWER(REPLACE(REPLACE(REPLACE({$column}, '.', ''), '-', ''), ' ', '')) LIKE ?";
            $bindings[] = "%{$compact}%";
        }

        return ['(' . implode(' OR ', $clauses) . ')', $bindings];
    }

    /**
     * Build SQL matching one token (doctor-bounded or general) across a set of columns.
     */
    private function buildTokenAcrossColumnsSql(array $columns, string $token, bool $doctorOnly, bool $includeCompact): array
    {
        $parts = [];
        $bindings = [];

        foreach ($columns as $column) {
            [$colSql, $colBindings] = $doctorOnly
                ? $this->buildDoctorBoundarySql($column)
                : $this->buildGeneralTokenColumnSql($column, $token, $includeCompact);

            $parts[] = $colSql;
            array_push($bindings, ...$colBindings);
        }

        return ['(' . implode(' OR ', $parts) . ')', $bindings];
    }

    /**
     * Filter product query using ANDed tokens, word-bounded doctor aliases on names/brands only, and compact brand matching.
     */
    public function applyProductSearchFilter(Builder $queryBuilder, string $rawQuery, bool $includeExtendedFields): void
    {
        $tokens = $this->tokenizeSearchQuery($rawQuery);
        if ($tokens === []) {
            return;
        }

        $productNameColumns = ['products.name_en', 'products.name_ar', 'products.short_name_en', 'products.short_name_ar', 'products.sku'];
        $brandColumns = ['name_en', 'name_ar'];
        $fullCompact = $this->normalizeCompactSearchValue($rawQuery);
        $useFullCompactShortcut = count($tokens) > 1
            && mb_strlen($fullCompact) >= 4
            && !$this->isDoctorHonorific($fullCompact);

        $queryBuilder->where(function (Builder $outer) use ($tokens, $productNameColumns, $brandColumns, $includeExtendedFields, $fullCompact, $useFullCompactShortcut) {
            $outer->where(function (Builder $andGroup) use ($tokens, $productNameColumns, $brandColumns, $includeExtendedFields) {
                foreach ($tokens as $token) {
                    $isDoctor = $this->isDoctorHonorific($token);

                    $andGroup->where(function (Builder $tokenGroup) use ($token, $isDoctor, $productNameColumns, $brandColumns, $includeExtendedFields) {
                        [$prodSql, $prodBindings] = $this->buildTokenAcrossColumnsSql($productNameColumns, $token, $isDoctor, !$isDoctor);
                        $tokenGroup->whereRaw($prodSql, $prodBindings);

                        [$brandSql, $brandBindings] = $this->buildTokenAcrossColumnsSql($brandColumns, $token, $isDoctor, !$isDoctor);
                        $tokenGroup->orWhereHas('brand', fn (Builder $b) => $b->whereRaw($brandSql, $brandBindings));

                        if ($isDoctor || !$includeExtendedFields) {
                            return;
                        }

                        [$descSql, $descBindings] = $this->buildTokenAcrossColumnsSql(['products.description_en', 'products.description_ar'], $token, false, false);
                        $tokenGroup->orWhereRaw($descSql, $descBindings);

                        [$catSql, $catBindings] = $this->buildTokenAcrossColumnsSql(['name_en', 'name_ar'], $token, false, false);
                        $tokenGroup->orWhereHas('category', fn (Builder $c) => $c->whereRaw($catSql, $catBindings))
                            ->orWhereHas('subCategory', fn (Builder $sc) => $sc->whereRaw($catSql, $catBindings))
                            ->orWhereHas('goals', fn (Builder $g) => $g->whereRaw($catSql, $catBindings));

                        [$richRelSql, $richRelBindings] = $this->buildTokenAcrossColumnsSql(['name_en', 'name_ar', 'description_en', 'description_ar'], $token, false, false);
                        $tokenGroup->orWhereHas('concerns', fn (Builder $cn) => $cn->whereRaw($richRelSql, $richRelBindings))
                            ->orWhereHas('skinTypes', fn (Builder $st) => $st->whereRaw($richRelSql, $richRelBindings));
                    });
                }
            });

            if ($useFullCompactShortcut) {
                $outer->orWhereHas('brand', function (Builder $b) use ($fullCompact) {
                    $b->whereRaw("LOWER(REPLACE(REPLACE(REPLACE(name_en, '.', ''), '-', ''), ' ', '')) LIKE ?", ["%{$fullCompact}%"])
                      ->orWhereRaw("LOWER(REPLACE(REPLACE(REPLACE(name_ar, '.', ''), '-', ''), ' ', '')) LIKE ?", ["%{$fullCompact}%"]);
                })->orWhereRaw("LOWER(REPLACE(REPLACE(REPLACE(products.name_en, '.', ''), '-', ''), ' ', '')) LIKE ?", ["%{$fullCompact}%"])
                  ->orWhereRaw("LOWER(REPLACE(REPLACE(REPLACE(products.name_ar, '.', ''), '-', ''), ' ', '')) LIKE ?", ["%{$fullCompact}%"]);
            }
        });
    }

    /**
     * Rank brand and product-name matches ahead of description, category, or concern matches.
     */
    public function applySearchPriorityOrdering(Builder $queryBuilder, string $rawQuery): void
    {
        $tokens = $this->tokenizeSearchQuery($rawQuery);
        if ($tokens === []) {
            return;
        }

        $nonDoctorTokens = array_values(array_filter($tokens, fn ($t) => !$this->isDoctorHonorific($t)));
        $brandAllParts = [];
        $brandAllBindings = [];
        foreach ($tokens as $token) {
            $isDoctor = $this->isDoctorHonorific($token);
            [$sql, $binds] = $this->buildTokenAcrossColumnsSql(['b.name_en', 'b.name_ar'], $token, $isDoctor, !$isDoctor);
            $brandAllParts[] = $sql;
            array_push($brandAllBindings, ...$binds);
        }

        $productTokens = $nonDoctorTokens !== [] ? $nonDoctorTokens : $tokens;
        $prodCols = ['products.name_en', 'products.name_ar', 'products.short_name_en', 'products.short_name_ar', 'products.sku'];

        $prodAllParts = [];
        $prodAllBindings = [];
        $anyNameParts = [];
        $anyNameBindings = [];
        foreach ($productTokens as $token) {
            $isDoctor = $this->isDoctorHonorific($token);
            [$pSql, $pBinds] = $this->buildTokenAcrossColumnsSql($prodCols, $token, $isDoctor, !$isDoctor);
            $prodAllParts[] = $pSql;
            array_push($prodAllBindings, ...$pBinds);

            [$aSql, $aBinds] = $this->buildTokenAcrossColumnsSql($prodCols, $token, $isDoctor, !$isDoctor);
            $anyNameParts[] = $aSql;
            array_push($anyNameBindings, ...$aBinds);

            [$bAnySql, $bAnyBinds] = $this->buildTokenAcrossColumnsSql(['b2.name_en', 'b2.name_ar'], $token, $isDoctor, !$isDoctor);
            $anyNameParts[] = "EXISTS (SELECT 1 FROM brands b2 WHERE b2.id = products.brand_id AND {$bAnySql})";
            array_push($anyNameBindings, ...$bAnyBinds);
        }

        $brandExistsSql = 'EXISTS (SELECT 1 FROM brands b WHERE b.id = products.brand_id AND ' . implode(' AND ', $brandAllParts) . ')';
        $prodAllSql = '(' . implode(' AND ', $prodAllParts) . ')';
        $anyNameSql = '(' . implode(' OR ', $anyNameParts) . ')';

        $caseSql = "CASE "
            . "WHEN {$brandExistsSql} THEN 0 "
            . "WHEN {$prodAllSql} THEN 1 "
            . "WHEN {$anyNameSql} THEN 2 "
            . "ELSE 3 END ASC";

        $bindings = array_merge($brandAllBindings, $prodAllBindings, $anyNameBindings);

        $queryBuilder->orderByRaw($caseSql, $bindings)
            ->orderBy('products.id', 'asc');
    }

    /**
     * Get live OMR price ranges (DB bounds + Setting-configured buckets with active product counts).
     */
}