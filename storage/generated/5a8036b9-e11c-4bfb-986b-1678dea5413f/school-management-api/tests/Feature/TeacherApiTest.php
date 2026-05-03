<?php

namespace Tests\Feature;

use Tests\TestCase;

class TeacherApiTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/teachers')->assertUnauthorized();
    }
}