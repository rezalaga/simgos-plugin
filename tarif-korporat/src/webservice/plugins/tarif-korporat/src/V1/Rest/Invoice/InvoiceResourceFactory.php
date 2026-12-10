<?php
namespace TarifKorporat\V1\Rest\Invoice;

class InvoiceResourceFactory
{
    public function __invoke($services)
    {
        return new InvoiceResource();
    }
}
