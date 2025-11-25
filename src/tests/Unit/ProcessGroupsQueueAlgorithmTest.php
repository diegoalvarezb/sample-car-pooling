<?php

namespace Tests\Unit;

use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Services\GroupService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProcessGroupsQueueAlgorithmTest extends TestCase
{
    /**
     * The group service instance.
     */
    private GroupService $groupService;

    /**
     * The group repository instance.
     */
    private GroupRepositoryInterface $groupRepository;

    /**
     * Set up the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
        $this->groupRepository = app(GroupRepositoryInterface::class);
    }

    /**
     * Test the process groups queue algorithm works as expected.
     */
    #[DataProvider('groupTestCasesProvider')]
    public function test_process_groups_queue_algorithm_works_as_expected(
        array $groups,
        int $seats,
        array $expected,
    ): void {
        $this->groupService->load($groups);
        $this->groupService->loadWaitingList($groups);

        $result = $this->groupService->selectGroupsToAllocate($seats);

        $this->assertSame($expected, $result);
    }

    /**
     * Test the process groups queue algorithm is optimized.
     */
    #[DataProvider('groupOptimizedTestCasesProvider')]
    public function test_process_groups_queue_algorithm_is_optimized(array $groups, int $seats, bool $expected): void
    {
        $this->groupService->load($groups);
        $this->groupService->loadWaitingList($groups);

        $result = $this->groupRepository->areThereGroupsForAllocation($seats);

        $this->assertSame($expected, $result);
    }

    /**
     * Provider for the group test cases.
     */
    public static function groupTestCasesProvider(): array
    {
        return [
            [
                [
                    ['id' => 1, 'people' => 1],
                    ['id' => 2, 'people' => 2],
                    ['id' => 3, 'people' => 4],
                ],
                4,
                [1 => 1, 2 => 2],
            ],
            [
                [
                    ['id' => 1, 'people' => 6],
                    ['id' => 2, 'people' => 4],
                    ['id' => 3, 'people' => 2],
                    ['id' => 4, 'people' => 1],
                    ['id' => 5, 'people' => 1],
                ],
                5,
                [2 => 4, 4 => 1],
            ],
            [
                [
                    ['id' => 1, 'people' => 6],
                    ['id' => 2, 'people' => 4],
                    ['id' => 3, 'people' => 2],
                    ['id' => 4, 'people' => 2],
                    ['id' => 5, 'people' => 2],
                ],
                5,
                [2 => 4],
            ],
            [
                [
                    ['id' => 1, 'people' => 5],
                    ['id' => 2, 'people' => 5],
                    ['id' => 3, 'people' => 5],
                    ['id' => 4, 'people' => 5],
                    ['id' => 5, 'people' => 1],
                ],
                4,
                [5 => 1],
            ],
            [
                [
                    ['id' => 1, 'people' => 1],
                    ['id' => 2, 'people' => 1],
                    ['id' => 3, 'people' => 1],
                    ['id' => 4, 'people' => 1],
                    ['id' => 5, 'people' => 2],
                ],
                5,
                [1 => 1, 2 => 1, 3 => 1, 4 => 1],
            ],
            [
                [
                    ['id' => 1, 'people' => 1],
                    ['id' => 2, 'people' => 1],
                    ['id' => 3, 'people' => 1],
                ],
                6,
                [1 => 1, 2 => 1, 3 => 1],
            ],
            [
                [
                    ['id' => 1, 'people' => 4],
                    ['id' => 2, 'people' => 5],
                    ['id' => 3, 'people' => 6],
                ],
                3,
                [],
            ],
            [
                [
                    ['id' => 1, 'people' => 1],
                ],
                0,
                [],
            ],
            [
                [
                    ['id' => 1, 'people' => 1],
                ],
                1,
                [1 => 1],
            ],
        ];
    }

    /**
     * Provider for the group optimized test cases.
     */
    public static function groupOptimizedTestCasesProvider(): array
    {
        return [
            [
                [
                    ['id' => 1, 'people' => 1],
                    ['id' => 2, 'people' => 2],
                    ['id' => 3, 'people' => 4],
                ],
                4,
                true,
            ],
            [
                [
                    ['id' => 1, 'people' => 6],
                    ['id' => 2, 'people' => 4],
                    ['id' => 3, 'people' => 2],
                    ['id' => 4, 'people' => 1],
                    ['id' => 5, 'people' => 1],
                ],
                5,
                true,
            ],
            [
                [
                    ['id' => 1, 'people' => 4],
                    ['id' => 2, 'people' => 5],
                    ['id' => 3, 'people' => 6],
                ],
                3,
                false,
            ],
            [
                [
                    ['id' => 1, 'people' => 1],
                ],
                0,
                false,
            ],
            [
                [
                    ['id' => 1, 'people' => 1],
                ],
                1,
                true,
            ],
        ];
    }
}
