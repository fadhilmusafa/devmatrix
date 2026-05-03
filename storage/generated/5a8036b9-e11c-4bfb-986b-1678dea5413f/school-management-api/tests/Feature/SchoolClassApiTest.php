<?php

namespace Tests\Feature;

use Tests\TestCase;

class SchoolClassApiTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/classes')->assertUnauthorized();
    }
}