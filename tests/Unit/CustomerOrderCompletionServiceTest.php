<?php

namespace Tests\Unit;

use App\Services\CustomerOrderCompletionService;
use PHPUnit\Framework\TestCase;

class CustomerOrderCompletionServiceTest extends TestCase
{
    public function test_all_required_order_lines_must_be_fulfilled(): void
    {
        $service = new CustomerOrderCompletionService();

        $this->assertTrue($service->quantitiesFulfill(
            [11 => 10, 12 => 5],
            [11 => 10, 12 => 7]
        ));

        $this->assertFalse($service->quantitiesFulfill(
            [11 => 10, 12 => 5],
            [11 => 10, 12 => 4]
        ));
    }

    public function test_extra_issued_lines_do_not_affect_completion(): void
    {
        $service = new CustomerOrderCompletionService();

        $this->assertTrue($service->quantitiesFulfill(
            [21 => 3],
            [21 => 3, 999 => 100]
        ));
    }

    public function test_order_without_required_lines_is_not_complete(): void
    {
        $service = new CustomerOrderCompletionService();

        $this->assertFalse($service->quantitiesFulfill([], [999 => 100]));
    }

    public function test_untouched_order_fulfilled_in_one_issue_is_full(): void
    {
        $service = new CustomerOrderCompletionService();

        $this->assertTrue($service->quantitiesAreSingleFullIssue(
            [11 => 10, 12 => 5],
            [11 => 10, 12 => 5],
            []
        ));
    }

    public function test_issue_with_only_one_order_category_is_not_full(): void
    {
        $service = new CustomerOrderCompletionService();

        $this->assertFalse($service->quantitiesAreSingleFullIssue(
            [11 => 10, 12 => 5],
            [12 => 5],
            []
        ));
    }

    public function test_final_installment_of_an_order_is_not_full(): void
    {
        $service = new CustomerOrderCompletionService();

        $this->assertFalse($service->quantitiesAreSingleFullIssue(
            [11 => 10, 12 => 5],
            [11 => 10],
            [12 => 5]
        ));
    }
}
