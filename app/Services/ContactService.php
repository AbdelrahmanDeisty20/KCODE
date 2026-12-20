<?php

namespace App\Services;

use App\Models\Contact;

class ContactService
{
    /**
     * Store a new contact message.
     */
    public function createContact(array $data, ?int $userId = null): array
    {
        $payload = [
            'topic'           => $data['topic'] ?? 'other',
            'title'           => $data['title'],
            'message'         => $data['message'],
            'phone'           => $data['phone'] ?? null,
            'email'           => $data['email'],
            'products_json'   => !empty($data['products']) && is_array($data['products']) ? array_values($data['products']) : null,
            'routine_json'    => !empty($data['routine']) && is_array($data['routine']) ? $data['routine'] : null,
            'order_reference' => $data['order_reference'] ?? ($data['order'] ?? null),
            'user_id'         => $userId,
            'status'          => 'pending',
        ];

        $contact = Contact::create($payload);

        return [
            'status'  => true,
            'message' => __('messages.contact_sent_successfully'),
            'data'    => $contact,
        ];
    }

    /**
     * Get contact history for a specific user.
     */
    public function getUserContacts(?int $userId): array
    {
        if (!$userId) {
            return [
                'status'  => false,
                'message' => __('messages.unauthorized'),
                'data'    => [],
            ];
        }

        $contacts = Contact::where('user_id', $userId)
            ->latest()
            ->get();

        return [
            'status'  => true,
            'message' => __('messages.contacts_retrieved_successfully'),
            'data'    => $contacts,
        ];
    }
}
