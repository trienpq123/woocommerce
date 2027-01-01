<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class PublicMediaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_object_storage_media_is_exposed_by_short_lived_redirect_only(): void
    {
        config(['filesystems.disks.public.driver' => 's3']);
        $disk = Mockery::mock();
        $disk->shouldReceive('exists')->with('product/example.jpg')->once()->andReturnTrue();
        $disk->shouldReceive('temporaryUrl')->with('product/example.jpg', Mockery::any())->once()->andReturn('https://storage.example.test/signed');
        Storage::shouldReceive('disk')->with('public')->once()->andReturn($disk);

        $this->get('/storage/product/example.jpg')->assertRedirect('https://storage.example.test/signed');
    }

    public function test_object_redirect_is_not_a_local_file_server(): void
    {
        config(['filesystems.disks.public.driver' => 'local']);
        $this->get('/storage/missing.jpg')->assertNotFound();
    }
}
