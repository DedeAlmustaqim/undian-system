<?php

namespace App\Imports;

use App\Models\Participant;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ParticipantsImport implements ToCollection, WithHeadingRow
{
    private int $eventId;
    private int $rowCount = 0;
    private int $skippedCount = 0;
    private array $errors = [];

    public function __construct(int $eventId)
    {
        $this->eventId = $eventId;
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            try {
                // Skip empty rows
                if (empty($row['name']) && empty($row['coupon_code'])) {
                    continue;
                }

                // Validate required fields
                if (empty($row['name']) || empty($row['coupon_code'])) {
                    $this->errors[] = "Row " . ($index + 2) . ": Name and coupon_code are required";
                    $this->skippedCount++;
                    continue;
                }

                // Check if coupon already exists
                $exists = Participant::where('event_id', $this->eventId)
                    ->where('coupon_code', $row['coupon_code'])
                    ->exists();

                if ($exists) {
                    $this->skippedCount++;
                    continue;
                }

                Participant::create([
                    'event_id' => $this->eventId,
                    'name' => $row['name'],
                    'coupon_code' => $row['coupon_code'],
                    'phone' => $row['phone'] ?? null,
                    'email' => $row['email'] ?? null,
                    'company' => $row['company'] ?? null,
                    'is_eligible' => true,
                ]);

                $this->rowCount++;
            } catch (\Exception $e) {
                $this->errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
                $this->skippedCount++;
            }
        }
    }

    public function getRowCount(): int
    {
        return $this->rowCount;
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}