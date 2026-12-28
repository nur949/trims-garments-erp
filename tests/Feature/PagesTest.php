<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Support\CompanyContext;
use App\Support\Navigation;
use App\Support\TemplatePages;
use Tests\TestCase;

/** Every panel page opens for a super admin, and AJAX navigation gets the partial markers. */
class PagesTest extends TestCase
{
    public function test_every_page_renders(): void
    {
        $company = $this->company();
        $admin = $this->superAdmin();

        $pages = [
            route('admin.dashboard'), route('admin.profile'),
            route('admin.users.index'), route('admin.users.create'), route('admin.users.edit', $admin),
            route('admin.roles.index'), route('admin.roles.create'),
            route('admin.activity.index'), route('admin.logins.index'),
        ];
        foreach (array_keys(config('settings')) as $group) {
            $pages[] = route('admin.settings', $group);
        }

        foreach (array_keys(config('admin.resources')) as $resource) {
            $pages[] = route('admin.resource.index', $resource);
            if (config("admin.resources.$resource.creatable", true)) {
                $pages[] = route('admin.resource.create', $resource);
            }
            $model = config("admin.resources.$resource.model");
            $first = CompanyContext::runAs($company->id, fn () => $model::query()->where(config("admin.resources.$resource.where", []))->first());
            if ($first) {
                $pages[] = route('admin.resource.edit', [$resource, $first->id]);
            }
        }

        foreach ($pages as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('id="admin-content"', false);
        }
    }

    public function test_every_menu_option_opens(): void
    {
        $this->company();
        $admin = $this->superAdmin();
        $this->actingAs($admin)->get(route('admin.dashboard'));

        $links = collect(app(Navigation::class)->items($admin))->pluck('url');
        $this->assertGreaterThan(80, $links->count());

        foreach ($links as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach (array_keys(collect(TemplatePages::reports())->collapse()->all()) as $report) {
            $this->actingAs($admin)->get(route('admin.page', 'reports.show.'.$report))->assertOk();
        }
    }

    public function test_template_pages_follow_permissions(): void
    {
        $user = $this->staff(['dashboard' => ['view'], 'sales' => ['view']]);

        $this->actingAs($user)->get(route('admin.page', 'documents.index.sales_invoice'))->assertOk()->assertSee('Sales invoices');
        $this->actingAs($user)->get(route('admin.page', 'documents.index.purchase_order'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.page', 'no.such.page'))->assertNotFound();
    }

    public function test_login_and_error_pages_render(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('Sign in');
        $this->company();
        $this->actingAs($this->superAdmin())->get(route('admin.resource.index', 'no-such-thing'))->assertNotFound()->assertSee('We could not find that page');
    }

    public function test_dashboard_lists_recent_changes(): void
    {
        $company = $this->company();
        ActivityLog::create(['company_id' => $company->id, 'event' => 'created', 'description' => 'Branch Tongi added']);

        $this->actingAs($this->superAdmin())->get(route('admin.dashboard'))->assertSee('Branch Tongi added')->assertSee('Company setup');
    }
}
