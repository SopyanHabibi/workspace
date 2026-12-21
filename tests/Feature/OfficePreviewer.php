<?php

use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function previewDoc(User $user, string $name, string $mime, string $contents): Document
{
    Storage::fake('local');

    $path = 'documents/' . uniqid() . '-' . $name;
    Storage::disk('local')->put($path, $contents);

    $project = $user->workspaces()->create(['name' => 'WS'])->projects()->create(['name' => 'P']);

    return $project->documents()->create([
        'name' => (string) Str::uuid(),
        'original_name' => $name,
        'path' => $path,
        'mime_type' => $mime,
        'size' => strlen($contents),
        'category' => 'other',
    ]);
}

function xlsxBytes(): string
{
    $book = new Spreadsheet();
    $sheet = $book->getActiveSheet();
    $sheet->setTitle('Data');
    $sheet->fromArray([['Nama', 'Nilai'], ['Budi', 90], ['Ani', 85]]);

    $tmp = tempnam(sys_get_temp_dir(), 'xl');
    (new Xlsx($book))->save($tmp);
    $bytes = file_get_contents($tmp);
    unlink($tmp);

    return $bytes;
}

function pptxBytes(): string
{
    $ns = 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
        . 'xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"';

    $presentation = "<?xml version=\"1.0\" encoding=\"UTF-8\"?><p:presentation {$ns}><p:sldIdLst><p:sldId id=\"256\" r:id=\"rId2\"/></p:sldIdLst></p:presentation>";

    $rels = '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide" Target="slides/slide1.xml"/></Relationships>';

    $slide = "<?xml version=\"1.0\" encoding=\"UTF-8\"?><p:sld {$ns}><p:cSld><p:spTree>"
        . '<p:sp><p:nvSpPr><p:cNvPr id="2" name="Title"/><p:cNvSpPr/><p:nvPr><p:ph type="title"/></p:nvPr></p:nvSpPr>'
        . '<p:txBody><a:bodyPr/><a:p><a:r><a:t>Judul Slide</a:t></a:r></a:p></p:txBody></p:sp>'
        . '<p:sp><p:nvSpPr><p:cNvPr id="3" name="Body"/><p:cNvSpPr/><p:nvPr><p:ph type="body"/></p:nvPr></p:nvSpPr>'
        . '<p:txBody><a:bodyPr/><a:p><a:r><a:t>Poin pertama</a:t></a:r></a:p><a:p><a:r><a:t>Poin kedua</a:t></a:r></a:p></p:txBody></p:sp>'
        . '</p:spTree></p:cSld></p:sld>';

    $tmp = tempnam(sys_get_temp_dir(), 'pp');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $zip->addFromString('ppt/presentation.xml', $presentation);
    $zip->addFromString('ppt/_rels/presentation.xml.rels', $rels);
    $zip->addFromString('ppt/slides/slide1.xml', $slide);
    $zip->close();

    $bytes = file_get_contents($tmp);
    unlink($tmp);

    return $bytes;
}

it('previews an xlsx file as sheets and rows', function () {
    $user = User::factory()->create();
    $doc = previewDoc($user, 'nilai.xlsx', 'application/zip', xlsxBytes()); // MIME "salah" sengaja dipakai

    $this->actingAs($user)
        ->getJson(route('documents.preview-data', $doc))
        ->assertOk()
        ->assertJsonPath('type', 'spreadsheet')
        ->assertJsonPath('sheets.0.name', 'Data')
        ->assertJsonPath('sheets.0.rows.1.0', 'Budi')
        ->assertJsonPath('sheets.0.rows.1.1', '90');
});

it('previews a csv file with a semicolon delimiter', function () {
    $user = User::factory()->create();
    $doc = previewDoc($user, 'data.csv', 'text/csv', "a;b\n1;2\n");

    $this->actingAs($user)
        ->getJson(route('documents.preview-data', $doc))
        ->assertOk()
        ->assertJsonPath('sheets.0.rows.1.0', '1')
        ->assertJsonPath('sheets.0.rows.1.1', '2');
});

it('previews a pptx file as slides with title and text', function () {
    $user = User::factory()->create();
    $doc = previewDoc($user, 'materi.pptx', 'application/zip', pptxBytes());

    $this->actingAs($user)
        ->getJson(route('documents.preview-data', $doc))
        ->assertOk()
        ->assertJsonPath('type', 'presentation')
        ->assertJsonPath('slides.0.title', 'Judul Slide')
        ->assertJsonPath('slides.0.paragraphs.0', 'Poin pertama')
        ->assertJsonPath('slides.0.paragraphs.1', 'Poin kedua');
});

it('returns a friendly error for a corrupt file', function () {
    $user = User::factory()->create();
    $doc = previewDoc($user, 'rusak.xlsx', 'application/zip', 'ini bukan file excel');

    $this->actingAs($user)
        ->getJson(route('documents.preview-data', $doc))
        ->assertStatus(422)
        ->assertJsonStructure(['error']);
});

it('does not offer structured preview for unsupported formats', function () {
    $user = User::factory()->create();
    $doc = previewDoc($user, 'lama.ppt', 'application/vnd.ms-powerpoint', 'x');

    $this->actingAs($user)
        ->getJson(route('documents.preview-data', $doc))
        ->assertNotFound();
});

it('forbids previewing another user\'s office file', function () {
    $owner = User::factory()->create();
    $doc = previewDoc($owner, 'nilai.xlsx', 'application/zip', xlsxBytes());

    $this->actingAs(User::factory()->create())
        ->getJson(route('documents.preview-data', $doc))
        ->assertForbidden();
});