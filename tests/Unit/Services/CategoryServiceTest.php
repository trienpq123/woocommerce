<?php

namespace Tests\Unit\Services;

use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Services\Admin\CategoryService;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_list_response_paginator()
    {
        $mockerRepo = Mockery::mock(CategoryRepositoryInterface::class);
        $fakePaginator = new LengthAwarePaginator(collect(['a', 'b', 'c']), 3, 10);
        $mockerRepo->ShouldReceive('getAll')
            ->once()
            ->with([
                'name' => 'a',
            ], 5)
            ->andReturn($fakePaginator);

        $service = new CategoryService($mockerRepo);

        $result = $service->getAll([
            'name' => 'a',
        ], 5);

        $this->assertSame($fakePaginator, $result);

    }
}
