<?php

namespace Tests\Feature;

use App\Models\FreeItem;
use App\Models\User;
use App\Services\FreeContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FreeTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://example.com';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['app.url' => 'https://billing.example.com', 'app.website_url' => self::SITE]);
    }

    public function test_the_website_menu_leads_to_every_free_tool(): void
    {
        $this->get(self::SITE)->assertOk()->assertSee('href="'.self::SITE.'/free"', false);
        $list = $this->get(self::SITE.'/free')->assertOk();
        foreach (FreeContent::TOOLS as $slug => $tool) {
            $list->assertSee('href="'.self::SITE.'/free/'.$slug.'"', false)->assertSee($tool['name']);
            $this->get(self::SITE.'/free/'.$slug)->assertOk()->assertSee('id="tool"', false);
        }
        $this->get('https://billing.example.com/free/no-such-tool')->assertNotFound();
    }

    public function test_an_admin_adds_a_free_service_and_it_shows_on_the_website(): void
    {
        $this->get(self::SITE.'/free')->assertDontSee('Free Services')->assertDontSee('Free Downloads');

        $this->actingAs($this->admin())->get($this->panel('admin.free.create'))->assertOk();
        $this->post($this->panel('admin.free.store'), ['type' => 'service', 'title' => 'Website check', 'description' => 'We look at it.', 'active' => '1'])->assertSessionHas('ok');
        $this->get(self::SITE.'/free')->assertSee('Free Services')->assertSee('Website check')->assertDontSee('Free Downloads');

        $this->post($this->panel('admin.free.update', FreeItem::sole()), ['title' => 'Website check'])->assertSessionHas('ok');
        $this->get($this->panel('admin.free'))->assertOk()->assertSee('Website check');
        $this->get(self::SITE.'/free')->assertDontSee('Website check');
    }

    public function test_an_uploaded_file_can_be_downloaded_until_it_is_replaced_or_deleted(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs($this->admin())->post($this->panel('admin.free.store'), ['type' => 'download', 'title' => 'Price list', 'active' => '1', 'file' => UploadedFile::fake()->create('মূল্য list.PDF', 20)])->assertSessionHas('ok');
        $item = FreeItem::sole();
        $first = $item->file;
        $this->get(self::SITE.'/free')->assertSee('Free Downloads')->assertSee(self::SITE.'/free/downloads/'.$item->id)->assertSee('PDF, 20 KB');
        $download = $this->get(self::SITE.'/free/downloads/'.$item->id)->assertOk();
        $this->assertStringStartsWith('attachment;', $download->headers->get('Content-Disposition'));

        $this->post($this->panel('admin.free.update', $item), ['title' => 'Price list', 'active' => '1', 'file' => UploadedFile::fake()->create('new.zip', 5)])->assertSessionHasNoErrors();
        $second = $item->fresh()->file;
        $disk->assertMissing($first)->assertExists($second);

        $this->post($this->panel('admin.free.update', $item), ['title' => 'Price list']);
        $this->get(self::SITE.'/free/downloads/'.$item->id)->assertNotFound();

        $this->post($this->panel('admin.free.delete', $item))->assertSessionHas('ok');
        $disk->assertMissing($second);
    }

    public function test_a_download_needs_a_file_of_an_allowed_kind(): void
    {
        $this->actingAs($this->admin());
        foreach ([null, UploadedFile::fake()->create('page.php', 1), UploadedFile::fake()->create('page.html', 1)] as $file) {
            $this->post($this->panel('admin.free.store'), ['type' => 'download', 'title' => 'Price list', 'file' => $file])->assertSessionHasErrors('file');
        }
        $this->assertSame(0, FreeItem::count());
    }

    public function test_only_admins_manage_free_items(): void
    {
        $this->post($this->panel('admin.free.store'), ['type' => 'service', 'title' => 'x'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($this->panel('admin.free.store'), ['type' => 'service', 'title' => 'x'])->assertForbidden();
        $this->assertSame(0, FreeItem::count());
    }

    /** The panels are on the billing domain, whichever domain the last request went to. */
    private function panel(string $route, ?FreeItem $item = null): string
    {
        return 'https://billing.example.com'.route($route, $item, absolute: false);
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }
}
