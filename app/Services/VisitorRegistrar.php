<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Visitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Checks a visitor (and any accompanying guests) in. Used by both the public
 * kiosk and the admin "Add Visitor" form.
 */
class VisitorRegistrar
{
    public function __construct(private VisitorPhotoService $photos)
    {
    }

    /**
     * @param  array        $attributes  validated visitor columns incl. employee_id and visitor_card_id
     * @param  array        $guests      rows for visitor_guests (name, visitor_card_id, organization, phone, email, address)
     * @param  string|null  $photo       base64 data URI from the webcam
     *
     * @throws ValidationException  if a card was taken between validation and saving
     */
    public function register(array $attributes, array $guests = [], ?string $photo = null): Visitor
    {
        $employee = Employee::findOrFail($attributes['employee_id']);

        // Serialise registrations so two kiosks (or a kiosk and the admin form)
        // can't hand out the same card at the same moment.
        $lock = Cache::lock('visitor-card-registration', 10);
        $lock->block(5);

        $photoPath = null;

        try {
            // Validation ran before we held the lock, so check the cards again
            $this->ensureCardsAreFree(array_merge(
                [$attributes['visitor_card_id']],
                array_column($guests, 'visitor_card_id'),
            ));

            $photoPath = $photo ? $this->photos->store($photo, $attributes['name']) : null;

            return DB::transaction(function () use ($attributes, $guests, $employee, $photoPath) {
                $now = now();

                $visitor = Visitor::create(array_merge($attributes, [
                    'department_id' => $employee->department_id,
                    'in_time'       => $now,
                    'image'         => $photoPath ?? 'no-image.png',
                ]));

                foreach ($guests as $guest) {
                    $visitor->guests()->create(array_merge($guest, [
                        'is_checkin' => true,
                        'in_time'    => $now,
                    ]));
                }

                return $visitor;
            });
        } catch (\Throwable $e) {
            // Don't leave an orphaned photo behind if saving failed
            $this->photos->delete($photoPath);

            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function ensureCardsAreFree(array $cardIds): void
    {
        foreach ($cardIds as $cardId) {
            if (Visitor::cardHolder($cardId)) {
                throw ValidationException::withMessages([
                    'visitor_card_id' => ['Card ID "' . $cardId . '" was just taken by another registration. Please use a different card.'],
                ]);
            }
        }
    }
}
