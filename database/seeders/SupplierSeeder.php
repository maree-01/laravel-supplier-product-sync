<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'TechSupply Co.',
                'code' => 'TECH001',
                'contact_email' => 'orders@techsupply.com',
                'contact_phone' => '+1-555-0101',
                'address' => '123 Tech Street, Silicon Valley, CA 94000',
                'is_active' => true,
            ],
            [
                'name' => 'Electronics Hub',
                'code' => 'ELEC002',
                'contact_email' => 'procurement@electronichub.com',
                'contact_phone' => '+1-555-0102',
                'address' => '456 Electronics Ave, Austin, TX 78701',
                'is_active' => true,
            ],
            [
                'name' => 'Global Parts Ltd.',
                'code' => 'GLOB003',
                'contact_email' => 'sales@globalparts.com',
                'contact_phone' => '+1-555-0103',
                'address' => '789 Global Blvd, New York, NY 10001',
                'is_active' => true,
            ],
            [
                'name' => 'Quality Components',
                'code' => 'QUAL004',
                'contact_email' => 'support@qualitycomp.com',
                'contact_phone' => '+1-555-0104',
                'address' => '321 Quality Lane, Boston, MA 02101',
                'is_active' => true,
            ],
            [
                'name' => 'Inactive Supplier',
                'code' => 'INAC005',
                'contact_email' => 'old@inactivesupplier.com',
                'contact_phone' => '+1-555-0105',
                'address' => '999 Inactive St, Nowhere, NV 89000',
                'is_active' => false,
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
