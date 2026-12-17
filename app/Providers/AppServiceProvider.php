<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Listeners\HandleAuthEvents;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Discount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialPeriod;
use App\Models\Invoice;
use App\Models\ParentProfile;
use App\Models\Payment;
use App\Models\PaymentCategory;
use App\Models\PaymentMethod;
use App\Models\PaymentRefund;
use App\Models\PaymentRule;
use App\Models\PaymentSchedule;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentPaymentExemption;
use App\Models\SystemSetting;
use App\Models\User;
use App\Observers\AcademicYearObserver;
use App\Observers\ParentProfileObserver;
use App\Observers\PaymentRuleObserver;
use App\Observers\SchoolSettingObserver;
use App\Observers\StudentObserver;
use App\Observers\UserObserver;
use App\Policies\AcademicYearPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\CashAccountPolicy;
use App\Policies\CashTransactionPolicy;
use App\Policies\DiscountPolicy;
use App\Policies\ExpenseCategoryPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\FinancialPeriodPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\ParentProfilePolicy;
use App\Policies\PaymentCategoryPolicy;
use App\Policies\PaymentMethodPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PaymentRefundPolicy;
use App\Policies\PaymentRulePolicy;
use App\Policies\PaymentSchedulePolicy;
use App\Policies\PaymentTypePolicy;
use App\Policies\RolePolicy;
use App\Policies\SchoolClassPolicy;
use App\Policies\SchoolSettingPolicy;
use App\Policies\SemesterPolicy;
use App\Policies\StudentPaymentExemptionPolicy;
use App\Policies\StudentPolicy;
use App\Policies\SystemSettingPolicy;
use App\Policies\UserPolicy;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        // Super Admin memiliki akses penuh melalui Gate::before,
        // kecuali aturan eksplisit seperti larangan menghapus diri sendiri atau audit log.
        Gate::before(function (User $user, string $ability): ?bool {
            if (in_array($ability, ['forceDelete', 'create', 'update', 'delete'], true)) {
                return null;
            }

            return $user->hasRole(UserRole::SuperAdmin->value) ? true : null;
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(SchoolSetting::class, SchoolSettingPolicy::class);
        Gate::policy(SystemSetting::class, SystemSettingPolicy::class);
        Gate::policy(AcademicYear::class, AcademicYearPolicy::class);
        Gate::policy(Semester::class, SemesterPolicy::class);
        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(ParentProfile::class, ParentProfilePolicy::class);
        Gate::policy(PaymentCategory::class, PaymentCategoryPolicy::class);
        Gate::policy(PaymentType::class, PaymentTypePolicy::class);
        Gate::policy(PaymentRule::class, PaymentRulePolicy::class);
        Gate::policy(PaymentSchedule::class, PaymentSchedulePolicy::class);
        Gate::policy(Discount::class, DiscountPolicy::class);
        Gate::policy(StudentPaymentExemption::class, StudentPaymentExemptionPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(PaymentRefund::class, PaymentRefundPolicy::class);
        Gate::policy(PaymentMethod::class, PaymentMethodPolicy::class);
        Gate::policy(CashAccount::class, CashAccountPolicy::class);
        Gate::policy(CashTransaction::class, CashTransactionPolicy::class);
        Gate::policy(ExpenseCategory::class, ExpenseCategoryPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(FinancialPeriod::class, FinancialPeriodPolicy::class);

        User::observe(UserObserver::class);
        SchoolSetting::observe(SchoolSettingObserver::class);
        Student::observe(StudentObserver::class);
        ParentProfile::observe(ParentProfileObserver::class);
        AcademicYear::observe(AcademicYearObserver::class);
        PaymentRule::observe(PaymentRuleObserver::class);

        Event::subscribe(HandleAuthEvents::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
