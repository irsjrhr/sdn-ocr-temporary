<?php

namespace Tests\Feature;

use Tests\TestCase;

class OcrStorageTest extends TestCase
{
    public function test_ocr_storage_routes_are_accessible_without_auth(): void
    {
        $this->get('/')->assertRedirect('/ocr/storage');
        $this->get('/ocr/storage')->assertOk()->assertSee('SDN-OCR Storage Explorer');
        $this->get('/ocr/storage/async')->assertOk()->assertSee('JTI')->assertSee('ULI');

        $this->get('/ocr/storage/JTI')->assertOk()->assertSee('SDN-OCR / JTI');
        $this->get('/ocr/storage/JTI/async')->assertOk()->assertSee('INV-JTI-2026-001.pdf');

        $this->get('/ocr/storage/ULI')->assertOk()->assertSee('SDN-OCR / ULI');
        $this->get('/ocr/storage/ULI/async')->assertOk()->assertSee('PO-ULI-2026-101.pdf');

        $this->get('/ocr/storage-preview?path=JTI/INV-JTI-2026-001.pdf')->assertOk();
        $this->get('/ocr/storage-download-bu/JTI')->assertOk();
    }
}
