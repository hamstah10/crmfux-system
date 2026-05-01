<?php

namespace App\Dto\Analytics;

class ConversionFunnelDto
{
    public int $leads     = 0;
    public int $qualified = 0;
    public int $quotes    = 0;
    public int $orders    = 0;
    public int $paid      = 0;

    public function leadToQuoteRate(): float
    {
        return $this->leads > 0 ? round($this->quotes / $this->leads * 100, 1) : 0.0;
    }

    public function leadToOrderRate(): float
    {
        return $this->leads > 0 ? round($this->orders / $this->leads * 100, 1) : 0.0;
    }

    public function quotesToOrderRate(): float
    {
        return $this->quotes > 0 ? round($this->orders / $this->quotes * 100, 1) : 0.0;
    }
}
