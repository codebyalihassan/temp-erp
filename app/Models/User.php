<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use App\ChatAppDeviceToken;
use App\ExhibitionDetail;
use App\Pdf;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Carbon\Carbon;
use OwenIt\Auditing\Contracts\Auditable;
use TCG\Voyager\Models\Role;

class User extends \TCG\Voyager\Models\User implements Auditable
{
    use HasApiTokens, HasFactory, Notifiable;
    use \OwenIt\Auditing\Auditable;

    /** Header clock choices. Stored in users.display_timezone. */
    public const DISPLAY_TIMEZONES = [
        'America/Chicago' => 'Texas',
        'Asia/Karachi' => 'PKT',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password', 'last_seen', 'allow_password_login', 'login_without_location', 'holy_screen', 'display_timezone',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'allow_password_login' => 'boolean',
        'login_without_location' => 'boolean',
        'holy_screen' => 'boolean',
    ];

    /**
     * Timezone used by the header clock. Defaults to Texas (app storage zone).
     */
    public function displayTimezone(): string
    {
        $tz = (string) ($this->display_timezone ?? '');

        return array_key_exists($tz, self::DISPLAY_TIMEZONES) ? $tz : 'America/Chicago';
    }

    public function displayTimezoneLabel(): string
    {
        return self::DISPLAY_TIMEZONES[$this->displayTimezone()];
    }

    /**
     * Whether this user may see the daily holy-book iframe window.
     */
    public function canSeeHolyScreen(): bool
    {
        return (bool) ($this->holy_screen ?? false);
    }

    /**
     * Whether this user may sign in with email/password (vs Zoho only).
     */
    public function canLoginWithPassword(): bool
    {
        return (bool) $this->allow_password_login;
    }

    /**
     * Whether this user may stay logged in without browser location access.
     */
    public function canLoginWithoutLocation(): bool
    {
        return (bool) $this->login_without_location;
    }
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }
//    public function hasAnyRole(array $roles)
//    {
//        return in_array($this->roles, $roles); // Adjust based on your `role` column setup
//    }
    public function isOnline()
    {
        return $this->last_seen && $this->last_seen->gt(now()->subMinutes(5));
    }

    public function designer1()
    {
        return $this->hasMany(Pdf::class, 'designer_name', 'id')->where('status', 0);
    }

    public function sales1()
    {
        return $this->hasMany(Pdf::class, 'user_id', 'id')->where('status', 0);
    }

    public function designer2()
    {
        return $this->hasMany(Pdf::class, 'designer_name', 'id')->where('status', 1);
    }

    public function sales2()
    {
        return $this->hasMany(Pdf::class, 'user_id', 'id')->where('status', 1);
    }

    public function designer3()
    {
        return $this->hasMany(Pdf::class, 'designer_name', 'id');
    }

    public function sales3()
    {
        return $this->hasMany(Pdf::class, 'user_id', 'id');
    }

    public function total_process()
    {
        return $this->hasMany(ExhibitionDetail::class, 'assign_id', 'id')->where('status', 2);
    }

    public function total_close()
    {
        return $this->hasMany(ExhibitionDetail::class, 'assign_id', 'id')->where('status', 3);
    }

    public function total_pending()
    {
        return $this->hasMany(ExhibitionDetail::class, 'assign_id', 'id')->where('status', 1);
    }

    public function total_complete()
    {
        return $this->hasMany(ExhibitionDetail::class, 'assign_id', 'id')->where('status', 6);
    }

    public function total_customer()
    {
        return $this->hasMany(Customer::class, 'sale_representative', 'id');
    }

    public function total_lead()
    {
        return $this->hasMany(ExhibitionDetail::class, 'assign_id', 'id');
    }

    public function total_inv()
    {
        return $this->hasMany(Invoice::class, 'sale_person', 'name')->whereMonth('created_at', Carbon::now()->month)->where('status', 2);
    }

    public function total_inv_all()
    {
        return $this->hasMany(Invoice::class, 'sale_person', 'name')->where('status', 2);
    }

    public function crm_representative()
    {
        return $this->hasOne(Representative::class);
    }

    public function total_query()
    {
        return $this->hasMany(UsCustomerOrderLastest::class, 'sale_representative_id', 'id')->wherein('status_order', [4, 5]);
    }

    public function children()
    {
        return $this->belongsToMany(User::class, 'user_users', 'parent_id',"child_id");
    }
    public function chat_app_device_tokens()
    {
        return $this->hasMany(ChatAppDeviceToken::class);
    }
    public function getProfileColorAndIconAttribute()
    {
        return iconNameAndColorOfString($this->name,$this->color);
    }

//    public function newQuery($excludeDeleted = true)
//    {
//        return parent::newQuery($excludeDeleted)->active();
//    }


//    public function scopeActive(Builder $builder): void
//    {
//        $builder->where('is_active', 1);
//    }

    protected static function booted()
    {
        static::addGlobalScope(new ActiveScope);
    }

    public function scopeActive(Builder $builder): void
    {
        $builder->withoutGlobalScope(ActiveScope::class)
            ->where('is_active', 1);
    }

    public function cliqUser()
    {
        return $this->hasOne(CliqUser::class, 'user_id');
    }

}

class ActiveScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $builder->where('is_active', 1);
    }
}
