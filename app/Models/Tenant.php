<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * @property ?string $line_channel_access_token
 * @property ?string $line_channel_secret
 * @property ?string $line_basic_id
 * @property ?int $plan_id
 *
 * @use HasFactory<TenantFactory>
 */
class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected static ?bool $hasDeletedAtColumn = null;

    protected $fillable = [
        'plan_id',
        'name',
        'domain',
        'stripe_customer_id',
        'stripe_subscription_id',
        'stripe_invoice_last_synced_at',
        'stripe_invoice_last_sync_count',
        'subscription_status',
        'subscription_current_period_end',
        'billing_option',
        'access_expires_at',
        'subscribed_room_limit',
        'subscribed_slipok_enabled',
        'subscribed_slipok_monthly_limit',
        'promptpay_number',
        'line_channel_id',
        'line_basic_id',
        'line_webhook_url',
        'line_channel_access_token',
        'line_channel_secret',
        'line_rich_menu_id',
        'support_contact_name',
        'support_contact_phone',
        'support_line_id',
        'default_water_fee',
        'default_electricity_fee',
        'utility_entry_reminder_day',
        'invoice_generate_day',
        'invoice_send_day',
        'invoice_due_day',
        'invoice_send_channels',
        'overdue_reminder_after_days',
        'overdue_reminder_channels',
        'notify_owner_payment_received',
        'notify_owner_utility_reminder_day',
        'notify_owner_invoice_create_day',
        'notify_owner_invoice_send_day',
        'notify_owner_overdue_digest',
        'notify_owner_channels',
        'plan',
        'status',
        'trial_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'date',
            'stripe_invoice_last_synced_at' => 'datetime',
            'stripe_invoice_last_sync_count' => 'integer',
            'subscription_current_period_end' => 'datetime',
            'access_expires_at' => 'datetime',
            'subscribed_room_limit' => 'integer',
            'subscribed_slipok_enabled' => 'boolean',
            'subscribed_slipok_monthly_limit' => 'integer',
            'default_water_fee' => 'decimal:2',
            'default_electricity_fee' => 'decimal:2',
            'utility_entry_reminder_day' => 'integer',
            'invoice_generate_day' => 'integer',
            'invoice_send_day' => 'integer',
            'invoice_due_day' => 'integer',
            'overdue_reminder_after_days' => 'integer',
            'notify_owner_payment_received' => 'boolean',
            'notify_owner_utility_reminder_day' => 'boolean',
            'notify_owner_invoice_create_day' => 'boolean',
            'notify_owner_invoice_send_day' => 'boolean',
            'notify_owner_overdue_digest' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function newModelQuery(): EloquentBuilder
    {
        $query = parent::newModelQuery();

        if (! static::supportsSoftDeletesColumn()) {
            return $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        return $query;
    }

    private static function supportsSoftDeletesColumn(): bool
    {
        if (static::$hasDeletedAtColumn !== null) {
            return static::$hasDeletedAtColumn;
        }

        try {
            static::$hasDeletedAtColumn = Schema::hasColumn((new static)->getTable(), 'deleted_at');
        } catch (Throwable) {
            static::$hasDeletedAtColumn = false;
        }

        return static::$hasDeletedAtColumn;
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function lineChannelAccessToken(): Attribute
    {
        return $this->encryptedNullableStringAttribute();
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function lineChannelSecret(): Attribute
    {
        return $this->encryptedNullableStringAttribute();
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function encryptedNullableStringAttribute(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?string => $this->decryptAttributeValue($value),
            set: fn (mixed $value): ?string => $this->encryptAttributeValue($value),
        );
    }

    private function decryptAttributeValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value)) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    private function encryptAttributeValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_scalar($value)) {
            return null;
        }

        return Crypt::encryptString((string) $value);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->subscriptionPlan();
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function resolvedPlan(): ?Plan
    {
        if ($this->relationLoaded('subscriptionPlan')) {
            /** @var ?Plan $plan */
            $plan = $this->getRelation('subscriptionPlan');

            return $plan;
        }

        return $this->subscriptionPlan()->first();
    }

    /**
     * @return HasMany<Room, $this>
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<NotificationLog, $this>
     */
    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * @return HasMany<LineWebhookLog, $this>
     */
    public function lineWebhookLogs(): HasMany
    {
        return $this->hasMany(LineWebhookLog::class);
    }

    /**
     * @return HasMany<LineMessage, $this>
     */
    public function lineMessages(): HasMany
    {
        return $this->hasMany(LineMessage::class);
    }

    /**
     * @return HasMany<BroadcastMessage, $this>
     */
    public function broadcasts(): HasMany
    {
        return $this->hasMany(BroadcastMessage::class);
    }

    /**
     * @return HasMany<SaasInvoice, $this>
     */
    public function saasInvoices(): HasMany
    {
        return $this->hasMany(SaasInvoice::class);
    }

    public function normalizedLineBasicId(): ?string
    {
        $value = trim((string) $this->line_basic_id);

        if ($value === '') {
            return null;
        }

        return Str::startsWith($value, '@') ? $value : '@'.$value;
    }

    public function lineAddFriendUrl(): ?string
    {
        $basicId = $this->normalizedLineBasicId();

        if ($basicId === null) {
            return null;
        }

        return 'https://line.me/R/ti/p/'.$basicId;
    }

    public function defaultWaterFeeAmount(): float
    {
        return (float) ($this->default_water_fee ?? 0);
    }

    public function defaultElectricityFeeAmount(): float
    {
        return (float) ($this->default_electricity_fee ?? 0);
    }

    public function utilityEntryReminderDayOfMonth(): int
    {
        return max(1, min(31, (int) ($this->utility_entry_reminder_day ?? 25)));
    }

    public function invoiceGenerateDayOfMonth(): int
    {
        return max(1, min(31, (int) ($this->invoice_generate_day ?? 1)));
    }

    public function invoiceSendDayOfMonth(): int
    {
        return max(1, min(31, (int) ($this->invoice_send_day ?? 2)));
    }

    public function invoiceDueDayOfNextMonth(): ?int
    {
        if ($this->invoice_due_day === null) {
            return null;
        }

        return max(1, min(31, (int) $this->invoice_due_day));
    }

    public function overdueReminderAfterDays(): int
    {
        return max(1, (int) ($this->overdue_reminder_after_days ?? 1));
    }

    /**
     * @return list<string>
     */
    public function invoiceSendChannels(): array
    {
        return $this->normalizeNotificationChannels($this->invoice_send_channels, ['line']);
    }

    /**
     * @return list<string>
     */
    public function overdueReminderChannels(): array
    {
        return $this->normalizeNotificationChannels($this->overdue_reminder_channels, ['line']);
    }

    public function shouldGenerateInvoicesOn(Carbon $date): bool
    {
        return $date->day === min($this->invoiceGenerateDayOfMonth(), $date->daysInMonth);
    }

    public function shouldSendInvoicesOn(Carbon $date): bool
    {
        return $date->day === min($this->invoiceSendDayOfMonth(), $date->daysInMonth);
    }

    public function shouldSendUtilityEntryReminderOn(Carbon $date): bool
    {
        return $date->day === min($this->utilityEntryReminderDayOfMonth(), $date->daysInMonth);
    }

    /**
     * @param  array<int, string>  $default
     * @return list<string>
     */
    private function normalizeNotificationChannels(?string $value, array $default): array
    {
        $normalized = strtolower(trim((string) $value));

        if ($normalized === '') {
            return $default;
        }

        if ($normalized === 'both') {
            return ['line', 'email'];
        }

        if (in_array($normalized, ['line', 'email'], true)) {
            return [$normalized];
        }

        return $default;
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isTrialExpired(): bool
    {
        $trialEndsAt = $this->getAttribute('trial_ends_at');

        if ($trialEndsAt === null || $trialEndsAt === '') {
            return false;
        }

        return $this->asDateTime($trialEndsAt)->endOfDay()->isPast();
    }

    public function isRegistrationTrial(): bool
    {
        $trialEndsAt = $this->getAttribute('trial_ends_at');

        return $trialEndsAt !== null
            && $trialEndsAt !== ''
            && $this->subscription_status !== 'active'
            && $this->resolvedPlan()?->slug === 'trial';
    }

    public function isTrialReadOnlyPeriod(): bool
    {
        if (! $this->isRegistrationTrial() || ! $this->isTrialExpired()) {
            return false;
        }

        $trialEnd = $this->asDateTime($this->getAttribute('trial_ends_at'))->endOfDay();

        return $trialEnd->copy()->addDays(7)->isFuture();
    }

    public function hasActiveSubscription(): bool
    {
        return in_array($this->subscription_status, ['active', 'trialing'], true);
    }

    public function effectiveRoomsLimit(): int
    {
        $plan = $this->resolvedPlan();

        if (($plan?->usesCustomRoomPricing() ?? false) && $this->subscribed_room_limit !== null) {
            return max(0, (int) $this->subscribed_room_limit);
        }

        return $plan?->roomsLimit() ?? 0;
    }

    public function slipOkAddonEnabled(): bool
    {
        $plan = $this->resolvedPlan();

        if (($plan?->usesCustomRoomPricing() ?? false)) {
            return (bool) $this->subscribed_slipok_enabled;
        }

        return $plan?->supportsSlipOk() ?? false;
    }

    public function effectiveSlipOkMonthlyLimit(): int
    {
        $plan = $this->resolvedPlan();

        if (($plan?->usesCustomRoomPricing() ?? false)) {
            if (! $this->slipOkAddonEnabled()) {
                return 0;
            }

            return max(0, (int) ($this->subscribed_slipok_monthly_limit ?? 0));
        }

        return $plan?->slipOkMonthlyLimit() ?? 0;
    }

    public function hasActivePrepaidAccess(): bool
    {
        $expiresAt = $this->access_expires_at;

        return $expiresAt instanceof Carbon && $expiresAt->isFuture();
    }

    public function hasPortalAccess(): bool
    {
        if ($this->isSuspended()) {
            return false;
        }

        if ($this->isRegistrationTrial()) {
            $trialEnd = $this->asDateTime($this->getAttribute('trial_ends_at'))->endOfDay();

            return $trialEnd->copy()->addDays(7)->isFuture();
        }

        if ($this->status === 'pending_checkout' && ! $this->hasActivePrepaidAccess()) {
            return false;
        }

        if ($this->hasActiveSubscription() || $this->hasActivePrepaidAccess()) {
            return true;
        }

        $plan = $this->resolvedPlan();
        if ($plan && (float) $plan->price_monthly > 0) {
            return false;
        }

        return ! $this->isTrialExpired();
    }

    public function canWrite(): bool
    {
        return $this->hasPortalAccess() && ! ($this->isRegistrationTrial() && $this->isTrialExpired());
    }
}
