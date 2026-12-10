<?php

namespace App\Models\Concerns;

/**
 * Address stored as province code/name, ward id/name and a free-text detail line.
 */
trait HasAddress
{
    public function fullAddress(): ?string
    {
        $parts = array_filter([$this->address_detail, $this->ward_name, $this->province]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * Detail line and ward, for places where the province is shown separately.
     */
    public function addressLine(): ?string
    {
        $parts = array_filter([$this->address_detail, $this->ward_name]);

        return $parts === [] ? null : implode(', ', $parts);
    }
}
