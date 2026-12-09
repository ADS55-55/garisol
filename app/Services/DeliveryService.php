<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\DispatchStatus;
use App\Enums\UserType;
use App\Models\Dispatch;
use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\StaffNotice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class DeliveryService
{
    public const FAIL_REASONS = [
        'Premises closed',
        'Refused',
        'Wrong address',
        'Damaged in transit',
        'Vehicle breakdown',
        'Other',
    ];

    public function __construct(private readonly StorageService $storage) {}

    public function assign(Dispatch $dispatch, Employee $employee, string $date, ?string $slot, ?string $instructions, User $by): Dispatch
    {
        abort_unless($dispatch->status === DispatchStatus::POSTED, 422, 'Only a posted dispatch can be assigned.');
        $dispatch->update([
            'assigned_employee_id' => $employee->id,
            'delivery_status' => DeliveryStatus::ASSIGNED,
            'scheduled_on' => $date,
            'slot' => $slot,
            'delivery_instructions' => $instructions,
            'driver_name' => $employee->name,
        ]);
        $employee->user?->notify(new StaffNotice(
            'Delivery assigned',
            $dispatch->dispatch_number.' is on your list for '.$date.'.',
            route('delivery.home'),
        ));
        app(AuditService::class)->logModel('delivery.assigned', $dispatch);

        return $dispatch->fresh('assignee');
    }

    public function reschedule(Dispatch $dispatch, string $date, string $note, User $by): Dispatch
    {
        abort_unless(in_array($dispatch->delivery_status, [DeliveryStatus::FAILED, DeliveryStatus::ASSIGNED, DeliveryStatus::RESCHEDULED], true), 422);
        $dispatch->update([
            'delivery_status' => DeliveryStatus::RESCHEDULED,
            'scheduled_on' => $date,
            'reschedule_note' => $note,
            'failed_at' => null,
        ]);
        app(AuditService::class)->logModel('delivery.rescheduled', $dispatch);

        return $dispatch->fresh();
    }

    public function start(Dispatch $dispatch, Employee $employee): Dispatch
    {
        $this->owns($dispatch, $employee);
        abort_unless(in_array($dispatch->delivery_status, [DeliveryStatus::ASSIGNED, DeliveryStatus::RESCHEDULED], true), 422, 'This delivery cannot be started.');
        abort_unless($dispatch->scheduled_on && $dispatch->scheduled_on->isSameDay(now()), 422, 'You can start this delivery on the scheduled day.');
        $dispatch->update(['delivery_status' => DeliveryStatus::OUT_FOR_DELIVERY]);
        app(AuditService::class)->logModel('delivery.started', $dispatch);

        return $dispatch->fresh();
    }

    /**
     * @param  array<string, UploadedFile|null>  $photos
     */
    public function deliver(Dispatch $dispatch, Employee $employee, array $data, array $photos): Dispatch
    {
        $this->owns($dispatch, $employee);
        abort_unless($dispatch->delivery_status === DeliveryStatus::OUT_FOR_DELIVERY, 422, 'Start the delivery before marking it delivered.');
        abort_if(blank($data['receiver_name'] ?? null), 422, 'Receiver name is required.');
        abort_unless(($photos['proof'] ?? null) instanceof UploadedFile, 422, 'A proof photo is required.');

        return DB::transaction(function () use ($dispatch, $employee, $data, $photos) {
            $partial = ($data['handover'] ?? 'all') === 'partial';
            $dispatch->update([
                'delivery_status' => DeliveryStatus::DELIVERED,
                'receiver_name' => $data['receiver_name'],
                'receiver_designation' => $data['receiver_designation'] ?? null,
                'handover' => $partial ? 'partial' : 'all',
                'pod_remarks' => $data['remarks'] ?? null,
                'pod_at' => now(),
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);
            foreach (['proof' => 'Proof of delivery', 'damage' => 'Damage', 'return' => 'Return slip'] as $key => $label) {
                $this->storePhoto($dispatch, $photos[$key] ?? null, $label, $employee);
            }
            if ($partial) {
                $this->alertDispatch($dispatch, 'Partial delivery', $dispatch->dispatch_number.' was handed over in part. '.$dispatch->receiver_name);
            }
            app(AuditService::class)->logModel('delivery.delivered', $dispatch);

            return $dispatch->fresh('documents');
        });
    }

    public function fail(Dispatch $dispatch, Employee $employee, string $reason, ?string $details, ?UploadedFile $photo, ?float $lat, ?float $lng): Dispatch
    {
        $this->owns($dispatch, $employee);
        abort_unless($dispatch->delivery_status === DeliveryStatus::OUT_FOR_DELIVERY, 422, 'Start the delivery before reporting a failure.');
        abort_unless(in_array($reason, self::FAIL_REASONS, true), 422, 'Pick a reason.');

        $dispatch->update([
            'delivery_status' => DeliveryStatus::FAILED,
            'fail_reason' => $reason,
            'fail_details' => $details,
            'failed_at' => now(),
            'latitude' => $lat,
            'longitude' => $lng,
        ]);
        $this->storePhoto($dispatch, $photo, 'Failed delivery', $employee);
        $this->alertDispatch($dispatch, 'Delivery failed', $dispatch->dispatch_number.' — '.$reason.'. Dispatch can reschedule it.');
        app(AuditService::class)->logModel('delivery.failed', $dispatch);

        return $dispatch->fresh();
    }

    public function owns(Dispatch $dispatch, Employee $employee): void
    {
        abort_unless((int) $dispatch->assigned_employee_id === (int) $employee->id, 404);
    }

    private function storePhoto(Dispatch $dispatch, ?UploadedFile $file, string $label, Employee $employee): void
    {
        if (! $file instanceof UploadedFile) {
            return;
        }
        $path = $this->storage->storeUploadedFile($this->shrink($file), 'documents/deliveries/'.$dispatch->id);
        Document::query()->create([
            'documentable_type' => $dispatch->getMorphClass(),
            'documentable_id' => $dispatch->id,
            'label' => $label,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'uploaded_by' => $employee->user_id,
        ]);
    }

    private function shrink(UploadedFile $file): UploadedFile
    {
        if ($file->getSize() <= 1024 * 1024 || ! function_exists('imagecreatefromstring')) {
            return $file;
        }
        $raw = file_get_contents($file->getRealPath());
        $image = @imagecreatefromstring($raw ?: '');
        if (! $image) {
            return $file;
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $max = 1280;
        if ($w > $max) {
            $nh = (int) round($h * ($max / $w));
            $copy = imagecreatetruecolor($max, $nh);
            imagecopyresampled($copy, $image, 0, 0, 0, 0, $max, $nh, $w, $h);
            imagedestroy($image);
            $image = $copy;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'pod');
        imagejpeg($image, $tmp, 70);
        imagedestroy($image);

        return new UploadedFile($tmp, pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.jpg', 'image/jpeg', null, true);
    }

    private function alertDispatch(Dispatch $dispatch, string $title, string $message): void
    {
        User::query()
            ->where('user_type', UserType::DISPATCH)
            ->where('is_active', true)
            ->get()
            ->each(fn (User $user) => $user->notify(new StaffNotice($title, $message, route('ops.deliveries'))));
    }
}
