<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\Pdf\BusinessDocumentPdfService;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Logo size per place (admin header and footer, login pages, PDF documents) and
 * no text beside an uploaded logo. The storefront is covered by PublicStorefrontThemeLogoTest.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class LogoSizeEverywhereTest extends TestCase
{
    use RefreshDatabase;

    /** 120x30 px PNG. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAHgAAAAeCAIAAABoq03CAAAARUlEQVR42u3QQQ0AAAgEoItjHGMbyxbOBxsJSPVwIApEi0a0aNEWRItGtGjRFkSLRrRo0YgWjWjRohEtGtGiRSNaNKI/WrZQlQDSSGEmAAAAAElFTkSuQmCC';

    private User $admin;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
        $this->admin = User::query()->create([
            'role_id' => Role::query()->where('slug', 'admin')->valueOrFail('id'),
            'username' => 'logo-size-admin',
            'email' => 'logo-size-admin@example.test',
            'password_hash' => Hash::make('OnlySynthetic123!'),
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) @unlink($file);
        parent::tearDown();
    }

    private function settings(array $values): void
    {
        app(SettingsService::class)->putMany($values, $this->admin->id);
    }

    private function withLogo(array $extra = []): void
    {
        Storage::disk('public')->put('site-assets/size-logo.png', (string) base64_decode(self::PNG));
        $this->settings(['site_logo_light_path' => 'site-assets/size-logo.png', 'site_logo_alt' => 'Ald1n logo', 'site_name' => 'Zz Firma Zz'] + $extra);
    }

    private function adminPage(): string
    {
        return (string) $this->actingAs($this->admin)->get('/admin/settings/appearance')->assertOk()->getContent();
    }

    public static function adminHeaderHeights(): array
    {
        return [
            'default' => [null, '32'],
            'saved' => ['44', '44'],
            'lower bound' => ['20', '20'],
            'upper bound' => ['56', '56'],
            'corrupted text' => ['abc', '32'],
            'above range' => ['57', '32'],
            'float' => ['40.5', '32'],
        ];
    }

    #[DataProvider('adminHeaderHeights')]
    public function test_admin_header_logo_height_and_no_name_text_beside_the_logo(?string $stored, string $height): void
    {
        $this->withLogo($stored === null ? [] : ['site_admin_logo_height' => $stored]);
        $html = $this->adminPage();

        self::assertMatchesRegularExpression('~<img id="siteHeaderLogo"[^>]*style="height:'.$height.'px"[^>]*alt="Ald1n logo"~', $html);
        self::assertStringNotContainsString('a1-brand__text', $html);
        self::assertStringNotContainsString('a1-brand__mark', $html);
        // The link keeps an accessible name without the text.
        self::assertMatchesRegularExpression('~<a class="a1-brand"[^>]*aria-label="Zz Firma Zz"~', $html);
    }

    public function test_admin_header_shows_the_name_text_when_there_is_no_logo(): void
    {
        $this->settings(['site_name' => 'Zz Firma Zz']);
        $html = $this->adminPage();

        self::assertStringNotContainsString('siteHeaderLogo', $html);
        self::assertStringContainsString('<span class="a1-brand__text">Zz Firma Zz</span>', $html);
        self::assertStringContainsString('<span class="a1-brand__mark" aria-hidden="true">A</span>', $html);
    }

    #[DataProvider('footerHeights')]
    public function test_admin_footer_logo_uses_the_footer_height(?string $stored, string $height): void
    {
        $this->withLogo(['site_footer_show_logo' => '1'] + ($stored === null ? [] : ['site_footer_logo_height' => $stored]));

        self::assertMatchesRegularExpression('~<img class="a1-footer__logo"[^>]*height="'.$height.'">~', $this->adminPage());
    }

    public static function footerHeights(): array
    {
        return ['default' => [null, '28'], 'saved' => ['40', '40'], 'corrupted' => ['abc', '28'], 'below range' => ['5', '28']];
    }

    public static function authHeights(): array
    {
        return [
            'default' => [null, '48'],
            'saved' => ['64', '64'],
            'lower bound' => ['32', '32'],
            'upper bound' => ['80', '80'],
            'corrupted text' => ['abc', '48'],
            'below range' => ['31', '48'],
            'above range' => ['81', '48'],
        ];
    }

    #[DataProvider('authHeights')]
    public function test_login_page_logo_height_and_no_text_beside_the_logo(?string $stored, string $height): void
    {
        $this->withLogo($stored === null ? [] : ['site_auth_logo_height' => $stored]);
        $html = (string) $this->get('/login')->assertOk()->getContent();

        self::assertMatchesRegularExpression('~<img class="auth-logo"[^>]*alt="Ald1n logo" height="'.$height.'">~', $html);
        self::assertStringNotContainsString('<span class="brand-mark">A</span>', $html);
        self::assertStringNotContainsString('ZZ FIRMA ZZ', $html);
    }

    public function test_login_page_shows_the_name_text_when_there_is_no_logo(): void
    {
        $this->settings(['site_name' => 'Zz Firma Zz']);
        $html = (string) $this->get('/login')->assertOk()->getContent();

        self::assertStringNotContainsString('auth-logo', $html);
        self::assertStringContainsString('<img class="a1-auth__mark" src="'.asset('assets/brand/ald1n-mark.svg').'" alt=""', $html);
        self::assertStringContainsString('ZZ FIRMA ZZ', $html);
    }

    // ---- PDF documents (unit: PDF points) ----

    private function squareLogo(): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'ald1n-sq-');
        $image = imagecreatetruecolor(60, 60);
        imagepng($image, $path);
        $this->files[] = $path;

        return $path;
    }

    private function ordersReportPdf(string $logo): string
    {
        return (new BusinessDocumentPdfService())->renderOrdersReport([
            'company_name' => 'ZzCompanyZz', 'company_logo_path' => $logo, 'generated_at' => 'x', 'summary' => [], 'orders' => [],
        ]);
    }

    public static function pdfHeights(): array
    {
        return [
            'default' => [null, '26.00'],
            'saved' => ['36', '36.00'],
            'lower bound' => ['16', '16.00'],
            'corrupted text' => ['abc', '26.00'],
            'above range' => ['37', '26.00'],
        ];
    }

    #[DataProvider('pdfHeights')]
    public function test_pdf_logo_height_follows_the_setting(?string $stored, string $drawn): void
    {
        $this->settings($stored === null ? [] : ['documents_logo_height' => $stored]);
        $pdf = $this->ordersReportPdf($this->squareLogo());

        self::assertStringContainsString('q '.$drawn.' 0 0 '.$drawn.' ', $pdf);
    }

    public function test_pdf_reports_keep_the_company_name_beside_the_logo(): void
    {
        self::assertStringContainsString('(ZzCompanyZz) Tj', $this->ordersReportPdf($this->squareLogo()));
        self::assertStringContainsString('(ZzCompanyZz) Tj', $this->ordersReportPdf(''));
    }

    public function test_pdf_document_header_drops_the_company_name_only_when_a_logo_is_drawn(): void
    {
        $render = fn (string $logo): string => (new BusinessDocumentPdfService())->renderOrderDocument([
            'document_type' => 'invoice', 'document_number' => 'RAC-1', 'status' => 'issued',
            'company_name' => 'ZzCompanyZz', 'company_logo_path' => $logo, 'customer_name' => 'Kupac',
        ], ['order_number' => 'ALD-1'], []);

        // The issuer card keeps printing the name; only the header occurrence goes.
        $without = substr_count($render(''), '(ZzCompanyZz) Tj');
        self::assertGreaterThanOrEqual(2, $without);
        self::assertSame($without - 1, substr_count($render($this->squareLogo()), '(ZzCompanyZz) Tj'));
    }

    // ---- E-mails ----

    private function prepareMail(): void
    {
        config()->set('app.url', 'https://cms.ald1n.com');
        $this->settings(['site_name' => 'Zz Firma Zz', 'site_logo_alt' => 'Zz Firma Zz']);
    }

    /** @return array{string,string} order e-mail HTML, management report e-mail HTML, notification e-mail HTML */
    private function mails(): array
    {
        $events = collect([(object) ['event_type' => 'order_created', 'subject' => 'Predmet', 'message' => 'Poruka', 'action_url' => null, 'metadata_json' => []]]);

        return [
            view('emails.order-events', ['events' => $events, 'recipientName' => 'Pera'])->render(),
            view('emails.management-report', ['delivery' => (object) ['period_from' => null, 'period_to' => null], 'summary' => []])->render(),
            (string) (new \Illuminate\Notifications\Messages\MailMessage())->greeting('Zdravo')->line('Tekst')->render(),
        ];
    }

    public static function emailHeights(): array
    {
        return ['default' => [null, '36', '144'], 'saved' => ['48', '48', '192'], 'corrupted' => ['abc', '36', '144'], 'above range' => ['65', '36', '144']];
    }

    #[DataProvider('emailHeights')]
    public function test_raster_logo_replaces_the_name_in_every_html_mail_header(?string $stored, string $height, string $width): void
    {
        $this->prepareMail();
        Storage::disk('public')->put('site-assets/mail-logo.png', (string) base64_decode(self::PNG));
        $this->settings(['site_logo_light_path' => 'site-assets/mail-logo.png'] + ($stored === null ? [] : ['email_logo_height' => $stored]));

        $img = '<img src="https://cms.ald1n.com/storage/site-assets/mail-logo.png" alt="Zz Firma Zz" height="'.$height.'" width="'.$width.'" style="display:block;border:0;height:'.$height.'px;width:'.$width.'px">';
        [$order, $report, $notification] = $this->mails();
        foreach (['order' => $order, 'report' => $report] as $name => $html) {
            self::assertStringContainsString($img, $html, $name);
        }
        // The notification layout runs through a CSS inliner that may reorder attributes and styles.
        self::assertStringContainsString('src="https://cms.ald1n.com/storage/site-assets/mail-logo.png"', $notification);
        self::assertStringContainsString('alt="Zz Firma Zz"', $notification);
        self::assertStringContainsString('height="'.$height.'"', $notification);
        self::assertStringContainsString('width="'.$width.'"', $notification);
        // The name is no longer header text next to the logo (it stays in the body/footer).
        self::assertStringNotContainsString('<strong style="font-size:20px">', $order);
        self::assertStringNotContainsString('<strong style="font-size:20px">', $report);
        self::assertStringContainsString('Obaveštenje o porudžbini', $order);
    }

    public function test_svg_only_logo_gives_the_name_text_and_no_image_in_every_html_mail(): void
    {
        $this->prepareMail();
        $svg = 'site-assets/'.\Illuminate\Support\Str::random(40).'.svg';
        Storage::disk('public')->put($svg, (new \App\Services\SvgSanitizer())->sanitize('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10" width="10" height="10"><rect width="10" height="10"/></svg>')->svg);
        $this->settings(['site_logo_light_path' => $svg]);

        // The storefront serves it, so the mail check is what leaves it out.
        self::assertStringContainsString('.svg', (string) \App\Support\PublicStorefrontAppearance::branding()['logo_light']['src']);
        [$order, $report, $notification] = $this->mails();
        foreach (['order' => $order, 'report' => $report] as $name => $html) {
            self::assertStringNotContainsString('<img', $html, $name);
            self::assertStringContainsString('<strong style="font-size:20px">'.e(config('app.name', 'Ald1n CMS')).'</strong>', $html, $name);
        }
        self::assertStringNotContainsString('site-assets/', $notification);
        self::assertStringContainsString(e(config('app.name')), $notification);
    }

    public function test_no_logo_gives_the_name_text_and_no_image_in_every_html_mail(): void
    {
        $this->prepareMail();
        [$order, $report, $notification] = $this->mails();

        self::assertStringNotContainsString('<img', $order);
        self::assertStringNotContainsString('<img', $report);
        self::assertStringContainsString('<strong style="font-size:20px">', $order);
        self::assertStringContainsString(e(config('app.name')), $notification);
    }

    public function test_a_long_running_process_sees_logo_changes_without_a_restart(): void
    {
        $this->prepareMail();
        Storage::disk('public')->put('site-assets/mail-logo.png', (string) base64_decode(self::PNG));
        $this->settings(['site_logo_light_path' => 'site-assets/mail-logo.png', 'site_logo_alt' => 'Prvi alt']);
        // Same process and same request object throughout, like a queue worker; nothing is cleared by hand.
        [$first] = $this->mails();
        self::assertStringContainsString('alt="Prvi alt"', $first);

        $this->settings(['site_logo_alt' => 'Drugi alt']);
        [$second] = $this->mails();
        self::assertStringContainsString('alt="Drugi alt"', $second);

        $this->settings(['site_logo_light_path' => '']);
        [$third] = $this->mails();
        self::assertStringNotContainsString('<img', $third);
        self::assertStringContainsString('<strong style="font-size:20px">', $third);
    }

    public function test_dark_only_logo_stays_on_the_dark_header_in_custom_mails_and_is_left_out_of_notifications(): void
    {
        $this->prepareMail();
        Storage::disk('public')->put('site-assets/dark-logo.png', (string) base64_decode(self::PNG));
        $this->settings(['site_logo_dark_path' => 'site-assets/dark-logo.png']);

        [$order, $report, $notification] = $this->mails();
        foreach (['order' => $order, 'report' => $report] as $name => $html) {
            self::assertStringContainsString('src="https://cms.ald1n.com/storage/site-assets/dark-logo.png"', $html, $name);
            self::assertStringContainsString('background:#172033;color:#fff;', $html, $name);
            self::assertStringNotContainsString('background:#ffffff;color:#172033', $html, $name);
        }
        self::assertStringNotContainsString('dark-logo.png', $notification);
        self::assertStringContainsString(e(config('app.name')), $notification);
    }

    public function test_dark_only_svg_logo_gives_the_name_text(): void
    {
        $this->prepareMail();
        $svg = 'site-assets/'.\Illuminate\Support\Str::random(40).'.svg';
        Storage::disk('public')->put($svg, (new \App\Services\SvgSanitizer())->sanitize('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10" width="10" height="10"><rect width="10" height="10"/></svg>')->svg);
        $this->settings(['site_logo_dark_path' => $svg]);

        [$order] = $this->mails();
        self::assertStringNotContainsString('<img', $order);
        self::assertStringContainsString('<strong style="font-size:20px">', $order);
    }

    public static function brokenAppUrls(): array
    {
        return ['empty' => [''], 'not a url' => ['not a url'], 'no scheme' => ['cms.ald1n.com'], 'with path' => ['https://cms.ald1n.com/sub']];
    }

    #[DataProvider('brokenAppUrls')]
    public function test_missing_or_malformed_app_url_gives_the_name_text_and_no_image(string $appUrl): void
    {
        $this->prepareMail();
        Storage::disk('public')->put('site-assets/mail-logo.png', (string) base64_decode(self::PNG));
        $this->settings(['site_logo_light_path' => 'site-assets/mail-logo.png']);
        config()->set('app.url', $appUrl);

        [$order, $report, $notification] = $this->mails();
        self::assertStringNotContainsString('<img', $order);
        self::assertStringNotContainsString('<img', $report);
        self::assertStringNotContainsString('mail-logo.png', $notification);
        self::assertStringContainsString('<strong style="font-size:20px">', $order);
    }

    public function test_deleted_logo_file_gives_the_name_text_and_no_image(): void
    {
        $this->prepareMail();
        Storage::disk('public')->put('site-assets/mail-logo.png', (string) base64_decode(self::PNG));
        $this->settings(['site_logo_light_path' => 'site-assets/mail-logo.png']);
        Storage::disk('public')->delete('site-assets/mail-logo.png');

        [$order, , $notification] = $this->mails();
        self::assertStringNotContainsString('<img', $order);
        self::assertStringNotContainsString('mail-logo.png', $notification);
        self::assertStringContainsString('<strong style="font-size:20px">', $order);
    }

    public function test_jpg_logo_is_used_in_mails(): void
    {
        $this->prepareMail();
        $jpeg = file_get_contents(dirname(__DIR__).'/Fixtures/pdf-logo.jpg');
        self::assertIsString($jpeg);
        Storage::disk('public')->put('site-assets/mail-logo.jpg', $jpeg);
        $this->settings(['site_logo_light_path' => 'site-assets/mail-logo.jpg']);

        [$order] = $this->mails();
        self::assertStringContainsString('src="https://cms.ald1n.com/storage/site-assets/mail-logo.jpg"', $order);
    }

    public function test_mail_logo_url_never_comes_from_the_request_host(): void
    {
        $this->prepareMail();
        Storage::disk('public')->put('site-assets/mail-logo.png', (string) base64_decode(self::PNG));
        $this->settings(['site_logo_light_path' => 'site-assets/mail-logo.png']);
        $this->app['request']->headers->set('Host', 'evil.example');

        [$order] = $this->mails();
        self::assertStringContainsString('src="https://cms.ald1n.com/', $order);
        self::assertStringNotContainsString('evil.example', $order);
    }

    // ---- PDF setting form ----

    /** @return array<string,string> */
    private function documentsForm(array $extra = []): array
    {
        return $extra + [
            'documents_company_name' => 'AP Computers', 'documents_company_address' => 'Primer ulica 1',
            'documents_company_city' => '11000 Beograd', 'documents_vat_rate' => '20', 'documents_payment_due_days' => '7',
        ];
    }

    /** Podatke na dokumentima čuva samo SuperAdministrator. */
    private function owner(): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'username' => 'logo-size-owner', 'email' => 'logo-size-owner@example.test',
            'password_hash' => Hash::make('OnlySynthetic123!'), 'status' => 'active',
        ]);
    }

    public function test_documents_form_shows_the_default_and_saves_a_valid_height(): void
    {
        $this->actingAs($this->owner())->get('/admin/settings/documents')->assertOk()
            ->assertSee('name="documents_logo_height" min="16" max="36" step="1" value="26"', false)
            ->assertSee('podrazumevano 26 pt');

        $this->put('/admin/settings/documents', $this->documentsForm(['documents_logo_height' => '30']))
            ->assertSessionHasNoErrors();
        self::assertSame('30', app(SettingsService::class)->get('documents_logo_height'));
    }

    public static function invalidPdfHeights(): array
    {
        return [
            'below range' => ['15'], 'above range' => ['37'], 'zero' => ['0'], 'negative' => ['-5'],
            'float' => ['26.5'], 'text' => ['abc'], 'empty' => [''], 'array' => [['30']],
        ];
    }

    #[DataProvider('invalidPdfHeights')]
    public function test_documents_form_rejects_an_invalid_height_and_stores_nothing(mixed $height): void
    {
        $this->actingAs($this->owner())->from('/admin/settings/documents')
            ->put('/admin/settings/documents', $this->documentsForm(['documents_logo_height' => $height]))
            ->assertSessionHasErrors(['documents_logo_height' => 'Visina logotipa na PDF dokumentima mora biti ceo broj od 16 do 36 pt.']);

        self::assertFalse(app(SettingsService::class)->hasStoredValue('documents_logo_height'));
        self::assertFalse(app(SettingsService::class)->hasStoredValue('documents_company_name'));
    }
}
