<?php

namespace Database\Seeders;

use App\Models\ProductionHoraire;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class ProductionHoraireSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = ['SAFI_TR1', 'SAFI_TR2', 'SAFI_TR3', 'JORF_TR1', 'JORF_TR2'];
        $hours = ['00H', '01H', '02H', '03H', '04H', '05H', '06H', '07H', '08H', '09H', '10H', '11H', 
                  '12H', '13H', '14H', '15H', '16H', '17H', '18H', '19H', '20H', '21H', '22H', '23H'];
        
        // Générer des données pour février 2023
        $startDate = Carbon::create(2023, 2, 24);
        $endDate = Carbon::create(2023, 2, 28);
        
        $data = [];
        
        for ($date = $startDate; $date->lte($endDate); $date->addDay()) {
            foreach ($units as $unit) {
                foreach ($hours as $hour) {
                    // Générer une valeur de production réaliste (entre 100 et 500)
                    $production = rand(100, 500);
                    
                    $data[] = [
                        'unite_prod' => $unit,
                        'date_prod' => $date->format('Y-m-d'),
                        'heure_prod' => $hour,
                        'prod_value' => $production,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }
        
        // Insérer par lots pour optimiser les performances
        foreach (array_chunk($data, 1000) as $chunk) {
            ProductionHoraire::insert($chunk);
        }
        
        $this->command->info('✅ Données de production horaire générées avec succès!');
        $this->command->info('📊 ' . count($data) . ' enregistrements créés');
        $this->command->info('🏭 Unités: ' . implode(', ', $units));
        $this->command->info('📅 Période: ' . $startDate->format('d/m/Y') . ' - ' . $endDate->format('d/m/Y'));
    }
}
