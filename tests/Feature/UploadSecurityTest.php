<?php

namespace Tests\Feature;

use App\Services\ArtworkService;
use App\Services\SvgSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UploadSecurityTest extends TestCase
{
    private ArtworkService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->svc = app(ArtworkService::class);
    }

    private function rejects(UploadedFile $f, string $contains): void
    {
        try {
            $this->svc->storeArtwork($f, 'artwork-tmp/t');
            $this->fail('Upload should have been rejected');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($contains, $e->errors()['artwork'][0]);
        }
    }

    public function test_valid_files_are_stored_privately_with_random_names(): void
    {
        $pdf = UploadedFile::fake()->createWithContent('My Logo (final).pdf', "%PDF-1.4\n%%EOF");
        $png = UploadedFile::fake()->image('logo.png', 40, 40);
        $a = $this->svc->storeArtwork($pdf, 'artwork-tmp/t');
        $b = $this->svc->storeArtwork($png, 'artwork-tmp/t');
        Storage::disk('local')->assertExists($a['path']);
        $this->assertStringNotContainsString('logo', $a['path']);
        $this->assertEquals('application/pdf', $a['mime']);
        $this->assertEquals('image/png', $b['mime']);
        $this->assertStringEndsWith('.pdf', $a['path']);
    }

    public function test_disallowed_extensions_are_rejected(): void
    {
        foreach (['shell.php', 'run.exe', 'page.html', 'x.phtml', 'a.php.png', 'doc.docx', 'x.js'] as $name) {
            $this->rejects(UploadedFile::fake()->createWithContent($name, 'hello'), $name === 'a.php.png' ? 'content' : 'not allowed');
        }
    }

    public function test_extension_must_match_real_content(): void
    {
        $this->rejects(UploadedFile::fake()->createWithContent('evil.png', '<?php system($_GET["c"]); ?>'), 'does not match');
        $this->rejects(UploadedFile::fake()->createWithContent('evil.pdf', '<?php echo 1;'), 'does not match');
        $this->rejects(UploadedFile::fake()->createWithContent('page.jpg', '<html><script>alert(1)</script></html>'), 'does not match');
    }

    public function test_pdf_with_javascript_is_rejected(): void
    {
        $this->rejects(UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n1 0 obj<</S/JavaScript/JS(app.alert(1))>>endobj\n%%EOF"), 'scripts');
    }

    public function test_size_limit_is_25mb(): void
    {
        $this->rejects(UploadedFile::fake()->create('big.pdf', 26 * 1024, 'application/pdf'), 'too large');
    }

    public function test_empty_files_are_rejected(): void
    {
        $this->rejects(UploadedFile::fake()->create('empty.pdf', 0), 'empty');
    }

    public function test_svg_is_sanitised(): void
    {
        $dirty = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script><a href="javascript:alert(1)"><rect width="10" height="10" onclick="x()"/></a><foreignObject><div>x</div></foreignObject><image href="https://evil.example/x.png"/><circle r="5" style="fill:url(javascript:1)"/></svg>';
        $meta = $this->svc->storeArtwork(UploadedFile::fake()->createWithContent('logo.svg', $dirty), 'artwork-tmp/t');
        $stored = Storage::disk('local')->get($meta['path']);
        $this->assertStringNotContainsString('script', strtolower($stored));
        $this->assertStringNotContainsString('onload', $stored);
        $this->assertStringNotContainsString('onclick', $stored);
        $this->assertStringNotContainsString('javascript', $stored);
        $this->assertStringNotContainsString('foreignObject', $stored);
        $this->assertStringNotContainsString('evil.example', $stored);
        $this->assertStringContainsString('<rect', $stored);
    }

    public function test_svg_with_entities_is_rejected_xxe(): void
    {
        $xxe = '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg"><text>&x;</text></svg>';
        $this->rejects(UploadedFile::fake()->createWithContent('x.svg', $xxe), 'DOCTYPE');
        $this->expectException(\InvalidArgumentException::class);
        (new SvgSanitizer)->sanitize('<html></html>');
    }

    public function test_receipts_allow_images_but_not_ai_files(): void
    {
        $ok = $this->svc->storeReceipt(UploadedFile::fake()->image('slip.jpg'), 'payments/x');
        Storage::disk('local')->assertExists($ok['path']);
        $this->expectException(ValidationException::class);
        $this->svc->storeReceipt(UploadedFile::fake()->createWithContent('a.ai', '%PDF-1.4'), 'payments/x');
    }

    public function test_private_files_need_a_signed_url(): void
    {
        $order = \App\Models\Order::create(['name' => 'T', 'phone' => '03001112222', 'city' => 'X', 'address' => 'Some address here', 'payment_method' => 'bank', 'status' => 'received']);
        $meta = $this->svc->storeArtwork(UploadedFile::fake()->image('a.png'), 'artwork/'.$order->number);
        $art = $order->artworks()->create($meta + ['kind' => 'customer', 'version' => 1]);
        $this->get('/files/artwork/'.$art->id)->assertForbidden();
        $r = $this->get($art->signedUrl())->assertOk();
        $this->assertEquals('nosniff', $r->headers->get('x-content-type-options'));
        $this->assertStringContainsString('attachment', $r->headers->get('content-disposition'));
    }
}
