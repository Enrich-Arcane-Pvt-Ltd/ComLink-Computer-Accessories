<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactInquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'status',
        'reply_message',
        'replied_at',
    ];

    protected $casts = [
        'replied_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (ContactInquiry $inquiry): void {
            \Illuminate\Support\Facades\Cache::forget('admin_dashboard_baseline');

            try {
                $admins = User::adminPanelUsers();
                if ($admins->isNotEmpty()) {
                    \Filament\Notifications\Notification::make()
                        ->title("New Contact Inquiry from {$inquiry->name}")
                        ->body((string) ($inquiry->subject ?: 'New customer message'))
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->info()
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('view')
                                ->label('View Inquiries')
                                ->url(\App\Filament\Resources\ContactInquiryResource\ContactInquiryResource::getUrl('index')),
                        ])
                        ->sendToDatabase($admins);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to send contact inquiry admin notification: ' . $e->getMessage());
            }
        });
        static::updated(fn () => \Illuminate\Support\Facades\Cache::forget('admin_dashboard_baseline'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('admin_dashboard_baseline'));
    }
}
