<?php

namespace Database\Seeders;

use App\Enums\MovementType;
use App\Enums\Role;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração: um estoque de materiais elétricos.
 * Fornecedores e CNPJs são fictícios.
 */
class DatabaseSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        if (User::where('email', 'admin@estoque.test')->exists()) {
            $this->command?->info('Dados de demonstração já existem. Nada a fazer.');

            return;
        }

        $admin = User::create([
            'name' => 'Administradora',
            'email' => 'admin@estoque.test',
            'password' => 'senha123',
            'role' => Role::Admin,
        ]);
        $operador = User::create([
            'name' => 'Operador do almoxarifado',
            'email' => 'operador@estoque.test',
            'password' => 'senha123',
            'role' => Role::Operador,
        ]);

        $cat = collect([
            'Cabos e fios' => 'Condutores flexíveis e rígidos',
            'Proteção' => 'Disjuntores, DR e DPS',
            'Comando' => 'Contatores, relés e botoeiras',
            'Automação' => 'CLPs, fontes e sensores',
            'Iluminação' => 'Lâmpadas, luminárias e reatores',
            'Infraestrutura' => 'Eletrodutos, caixas e conectores',
        ])->map(fn ($desc, $name) => Category::create(['name' => $name, 'description' => $desc]));

        $sup = collect([
            ['name' => 'Distribuidora Cerrado Elétrica', 'cnpj' => '11222333000181', 'email' => 'vendas@cerradoeletrica.test', 'phone' => '(62) 3200-1000'],
            ['name' => 'Automação Centro-Oeste', 'cnpj' => '63079094000156', 'email' => 'comercial@aco.test', 'phone' => '(62) 3300-2000'],
            ['name' => 'Luz & Cia Materiais', 'cnpj' => '32868617000110', 'email' => 'pedidos@luzecia.test', 'phone' => '(61) 3400-3000'],
        ])->map(fn ($s) => Supplier::create($s));

        // [categoria, fornecedor, sku, nome, unidade, custo, venda, mínimo, entrada inicial, saídas]
        $items = [
            ['Cabos e fios', 0, 'CB-FLEX-2.5-AZ', 'Cabo flexível 2,5 mm² azul 750 V', Unit::Metro, 2.10, 3.90, 200, 600, [120, 90, 150]],
            ['Cabos e fios', 0, 'CB-FLEX-4.0-PT', 'Cabo flexível 4,0 mm² preto 750 V', Unit::Metro, 3.40, 6.20, 150, 300, [80, 60]],
            ['Cabos e fios', 0, 'CB-PP-3X1.5', 'Cabo PP 3 × 1,5 mm²', Unit::Metro, 5.80, 9.90, 100, 120, [40, 35]],
            ['Proteção', 0, 'DJ-1P-16C', 'Disjuntor DIN monopolar 16 A curva C', Unit::Unidade, 11.50, 21.90, 20, 60, [12, 8]],
            ['Proteção', 0, 'DJ-2P-32C', 'Disjuntor DIN bipolar 32 A curva C', Unit::Unidade, 39.00, 69.90, 10, 25, [6, 5, 7]],
            ['Proteção', 1, 'DR-4P-40-30', 'Interruptor DR tetrapolar 40 A 30 mA', Unit::Unidade, 145.00, 239.00, 4, 6, [3]],
            ['Proteção', 1, 'DPS-275-20', 'DPS 275 V 20 kA classe II', Unit::Unidade, 38.00, 64.90, 8, 15, [4]],
            ['Comando', 1, 'CT-12A-220', 'Contator tripolar 12 A bobina 220 V', Unit::Unidade, 72.00, 125.00, 6, 14, [5, 4]],
            ['Comando', 1, 'RL-TERM-7-10', 'Relé térmico 7 a 10 A', Unit::Unidade, 88.00, 149.00, 4, 8, [2]],
            ['Comando', 1, 'BT-PUL-VD', 'Botão pulsador 22 mm verde NA', Unit::Unidade, 9.50, 17.90, 15, 40, [6]],
            ['Comando', 1, 'BT-EMER-40', 'Botão de emergência cogumelo 40 mm', Unit::Unidade, 24.00, 42.00, 10, 12, [5]],
            ['Automação', 1, 'CLP-16ES-24V', 'CLP compacto 8 entradas e 8 saídas 24 Vcc', Unit::Unidade, 690.00, 1090.00, 2, 5, [2]],
            ['Automação', 1, 'FT-24V-5A', 'Fonte chaveada 24 Vcc 5 A trilho DIN', Unit::Unidade, 115.00, 189.00, 4, 10, [3]],
            ['Automação', 1, 'SN-IND-M18', 'Sensor indutivo M18 PNP NA', Unit::Unidade, 54.00, 92.00, 8, 20, [9, 6]],
            ['Iluminação', 2, 'LP-LED-9W', 'Lâmpada LED bulbo 9 W 6500 K', Unit::Unidade, 5.20, 10.90, 50, 200, [70, 60]],
            ['Iluminação', 2, 'LM-TUBO-18W', 'Luminária tubular LED 18 W', Unit::Unidade, 32.00, 59.90, 10, 24, [9]],
            ['Infraestrutura', 0, 'EL-COR-25', 'Eletroduto corrugado 25 mm (rolo 50 m)', Unit::Rolo, 58.00, 99.00, 5, 12, [4, 5]],
            ['Infraestrutura', 0, 'CX-4X2', 'Caixa de embutir 4 × 2', Unit::Unidade, 0.95, 2.20, 100, 300, [80]],
            ['Infraestrutura', 2, 'CN-WAGO-3', 'Conector de alavanca 3 vias (cx 50)', Unit::Caixa, 42.00, 74.90, 6, 10, [6]],
        ];

        foreach ($items as [$category, $supplier, $sku, $name, $unit, $cost, $sale, $min, $in, $outs]) {
            $product = Product::create([
                'category_id' => $cat[$category]->id,
                'supplier_id' => $sup[$supplier]->id,
                'sku' => $sku,
                'name' => $name,
                'unit' => $unit,
                'cost_price' => 0,
                'sale_price' => $sale,
                'min_stock' => $min,
            ]);

            $stock->register($product, MovementType::Entrada, $in, $admin, $cost, 'NF '.random_int(10000, 99999), 'Compra inicial');
            foreach ($outs as $i => $qty) {
                $stock->register($product, MovementType::Saida, $qty, $operador, document: 'REQ-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT), note: $i ? null : 'Requisição de obra');
            }
        }

        // um inventário com diferença, para o histórico ter um ajuste
        $lamp = Product::where('sku', 'LP-LED-9W')->first();
        $stock->register($lamp, MovementType::Ajuste, $lamp->stock - 2, $admin, note: 'Inventário mensal: 2 unidades quebradas');
    }
}
