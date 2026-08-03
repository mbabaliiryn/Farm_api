<?php

namespace App\Http\Controllers\API\Livestock;

use App\Http\Controllers\Controller;
use App\Models\Livestock\Livestock;
use App\Models\Livestock\AnimalRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class LivestockController extends Controller
{
 
    public function index(Request $request)
    {
        // $user = auth()->user();
                $user = Auth::user();
        $query = Livestock::with('location')->where('business_id', $user->business_id);

        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('species')) {
            $query->where('species', $request->species);
        }

        $livestock = $query->paginate($request->get('limit', 50));
        return response()->json($livestock);
    }

   
    public function show($id)
    {
        $animal = Livestock::with('location')->findOrFail($id);
        return response()->json($animal);
    }


    public function store(Request $request)
    {
        $request->validate([
            'tag_id' => 'required|unique:livestocks',
            'species' => 'required',
            'gender' => 'required|in:male,female'
        ]);

        $user = Auth::user();
        $data = $request->all();
        $data['user_id'] = $user->id;
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;
        $data = $this->normalizeNullableFields($data);

        if (isset($data['source'])) {
            $data['source'] = $this->normalizeSource($data['source']);
        }

        $animal = Livestock::create($data);
        return response()->json($animal, 201);
    }


    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $animal = Livestock::where('id', $id)
            ->where('business_id', $user->business_id)
            ->where('branch_id', $user->branch_id)
            ->firstOrFail();
        $data = $request->all();
        $data['user_id'] = $user->id;
        $data['business_id'] = $user->business_id;
        $data['branch_id'] = $user->branch_id;
        $data = $this->normalizeNullableFields($data);

        if (isset($data['source'])) {
            $data['source'] = $this->normalizeSource($data['source']);
        }

        $animal->update($data);
        return response()->json($animal);
    }

    private function normalizeSource(?string $source): ?string
    {
        return match ($source) {
            'born_on_farm', 'born' => 'born',
            'purchased' => 'purchased',
            'donated', 'transferred' => 'purchased',
            default => $source,
        };
    }

    private function normalizeNullableFields(array $data): array
    {
        $nullableFields = [
            'animal_code',
            'qr_code',
            'source',
            'purchase_date',
            'purchase_price',
            'location_id',
            'batch_id',
            'mother_id',
            'father_id',
            'photo_path',
            'notes',
        ];

        foreach ($nullableFields as $field) {
            if (array_key_exists($field, $data) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }


    public function destroy($id)
    {
        $user = Auth::user();
        Livestock::where('id', $id)
            ->where('business_id', $user->business_id)
            ->where('branch_id', $user->branch_id)
            ->firstOrFail()
            ->delete();
        return response()->json(['message' => 'Animal deleted successfully']);
    }


    public function getRecords($id, Request $request)
    {
        $query = AnimalRecord::where('animal_id', $id)->with('recorder:id,name');

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $records = $query->orderBy('date', 'desc')->get();
        return response()->json($records);
    }

     function storeRecord($id, Request $request)
    {
        $request->validate([
            'type' => 'required|in:health,breeding,growth,weight',
            'date' => 'required|date'
        ]);

        $record = AnimalRecord::create([
            'animal_id' => $id,
            'type' => $request->type,
            'date' => $request->date,
            'details' => $request->details,
            'notes' => $request->notes,
            'recorded_by' => Auth::id()
        ]);

        return response()->json($record, 201);
    }
    // FEED CONSUMPTION ANALYSIS

    public function getFeedConsumptionSummary($id, Request $request)
    {
        $animal = Livestock::findOrFail($id);
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $query = $animal->feedAllocations();
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }

        $allocations = $query->with('feed')->get();
        
        $summary = [
            'total_quantity' => $allocations->sum('quantity'),
            'total_cost' => 0,
            'by_feed_type' => [],
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ]
        ];

        foreach ($allocations as $allocation) {
            if ($allocation->feed) {
                $feedType = $allocation->feed->feed_type;
                $costPerUnit = $allocation->feed->cost_per_unit ?? 0;
                $cost = $allocation->quantity * $costPerUnit;
                
                $summary['total_cost'] += $cost;
                
                if (!isset($summary['by_feed_type'][$feedType])) {
                    $summary['by_feed_type'][$feedType] = [
                        'quantity' => 0,
                        'cost' => 0
                    ];
                }
                
                $summary['by_feed_type'][$feedType]['quantity'] += $allocation->quantity;
                $summary['by_feed_type'][$feedType]['cost'] += $cost;
            }
        }

        return response()->json($summary);
    }

    public function getFeedCostPerAnimal($id, Request $request)
    {
        $response = $this->getFeedConsumptionSummary($id, $request);
        $data = json_decode($response->content(), true);
        return response()->json(['feed_cost' => $data['total_cost']]);
    }

    public function calculateFCR($id, Request $request)
    {
        $animal = Livestock::findOrFail($id);
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $weightsQuery = $animal->weights();
        
        if ($startDate && $endDate) {
            $weightsQuery->whereBetween('recorded_at', [$startDate, $endDate]);
        } elseif ($startDate) {
            $weightsQuery->where('recorded_at', '>=', $startDate);
        } elseif ($endDate) {
            $weightsQuery->where('recorded_at', '<=', $endDate);
        }
        
        $weights = $weightsQuery->orderBy('recorded_at', 'asc')->get();
        
        if ($weights->count() < 2) {
            return response()->json(['error' => 'Need at least 2 weight records'], 400);
        }
        
        $startWeight = $weights->first()->weight;
        $endWeight = $weights->last()->weight;
        $weightGain = $endWeight - $startWeight;
        
        if ($weightGain <= 0) {
            return response()->json(['error' => 'No weight gain recorded'], 400);
        }
        
        // Get total feed consumed
        $feedQuery = $animal->feedAllocations();
        if ($startDate) $feedQuery->where('date', '>=', $startDate);
        if ($endDate) $feedQuery->where('date', '<=', $endDate);
        $totalFeedConsumed = $feedQuery->sum('quantity');
        
        if ($totalFeedConsumed <= 0) {
            return response()->json(['error' => 'No feed data recorded'], 400);
        }
        
        // FCR = Feed consumed / Weight gain
        $fcr = $totalFeedConsumed / $weightGain;
        
        $result = [
            'fcr' => round($fcr, 2),
            'feed_consumed' => $totalFeedConsumed,
            'weight_gain' => round($weightGain, 2),
            'start_weight' => $startWeight,
            'end_weight' => $endWeight,
            'period' => [
                'start' => $startDate ?? $weights->first()->recorded_at->format('Y-m-d'),
                'end' => $endDate ?? $weights->last()->recorded_at->format('Y-m-d')
            ]
        ];

        return response()->json($result);
    }

    // HEALTH TRIGGERS

    public function getVaccinationReminders($id, Request $request)
    {
        $animal = Livestock::findOrFail($id);
        $days = $request->get('days', 7);

        $reminders = $animal->healthRecords()
            ->where('type', 'vaccine')
            ->whereNotNull('next_due_date')
            ->where('next_due_date', '>=', now())
            ->where('next_due_date', '<=', now()->addDays($days))
            ->with('medication')
            ->orderBy('next_due_date', 'asc')
            ->get();

        return response()->json($reminders);
    }

    public function getOverdueVaccinations($id)
    {
        $animal = Livestock::findOrFail($id);

        $overdue = $animal->healthRecords()
            ->where('type', 'vaccine')
            ->whereNotNull('next_due_date')
            ->where('next_due_date', '<', now())
            ->with('medication')
            ->orderBy('next_due_date', 'asc')
            ->get();

        return response()->json($overdue);
    }

    public function checkWithdrawalPeriod($id)
    {
        $animal = Livestock::findOrFail($id);

        // Check health records
        $healthRecordInWithdrawal = $animal->healthRecords()
            ->whereNotNull('withdrawal_end_date')
            ->where('withdrawal_end_date', '>=', now())
            ->exists();

        if ($healthRecordInWithdrawal) {
            return response()->json(['in_withdrawal' => true]);
        }

        // Check treatments
        $treatmentInWithdrawal = $animal->treatments()
            ->whereNotNull('withdrawal_end_date')
            ->where('withdrawal_end_date', '>=', now())
            ->exists();

        return response()->json(['in_withdrawal' => $treatmentInWithdrawal]);
    }

    public function getWithdrawalPeriodDetails($id)
    {
        $animal = Livestock::findOrFail($id);
        $withdrawalRecords = [];

        // From health records
        $healthRecords = $animal->healthRecords()
            ->whereNotNull('withdrawal_end_date')
            ->where('withdrawal_end_date', '>=', now())
            ->with('medication')
            ->get();

        foreach ($healthRecords as $record) {
            $withdrawalRecords[] = [
                'source' => 'health_record',
                'id' => $record->id,
                'type' => $record->type,
                'medication' => $record->medication ? $record->medication->name : $record->treatment_name,
                'administered_date' => $record->administered_date->format('Y-m-d'),
                'withdrawal_end_date' => $record->withdrawal_end_date->format('Y-m-d'),
                'days_remaining' => $record->withdrawal_end_date->diffInDays(now())
            ];
        }

        // From treatments
        $treatments = $animal->treatments()
            ->whereNotNull('withdrawal_end_date')
            ->where('withdrawal_end_date', '>=', now())
            ->with('medicationRel')
            ->get();

        foreach ($treatments as $treatment) {
            $withdrawalRecords[] = [
                'source' => 'treatment',
                'id' => $treatment->id,
                'diagnosis' => $treatment->diagnosis,
                'medication' => $treatment->medicationRel ? $treatment->medicationRel->name : $treatment->medication,
                'treatment_date' => $treatment->date->format('Y-m-d'),
                'withdrawal_end_date' => $treatment->withdrawal_end_date->format('Y-m-d'),
                'days_remaining' => $treatment->withdrawal_end_date->diffInDays(now())
            ];
        }

        if (empty($withdrawalRecords)) {
            return response()->json([
                'status' => 'clear',
                'message' => 'Animal is clear for production',
                'records' => []
            ]);
        }

        return response()->json([
            'status' => 'warning',
            'message' => 'Animal is in withdrawal period. Do not use for production.',
            'records' => $withdrawalRecords
        ]);
    }

    public function getHealthSummary($id, Request $request)
    {
        $animal = Livestock::findOrFail($id);
        $days = $request->get('days', 30);

        $treatments = $animal->treatments()
            ->where('date', '>=', now()->subDays($days))
            ->get();

        $diagnoses = $treatments->pluck('diagnosis')->filter()->unique()->values();
        
        return response()->json([
            'total_treatments' => $treatments->count(),
            'diagnoses' => $diagnoses,
            'is_at_risk' => $treatments->count() > 2,
            'period_days' => $days
        ]);
    }

    public function detectDiseaseOutbreak(Request $request)
    {
        $user = Auth::user();
        $branchId = $request->get('branch_id', $user->branch_id);
        $locationId = $request->get('location_id');
        $days = $request->get('days', 7);
        $threshold = $request->get('threshold', 3);

        $query = Livestock::where('business_id', $user->business_id);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $animals = $query->with(['treatments' => function($q) use ($days) {
            $q->where('date', '>=', now()->subDays($days));
        }])->get();

        $diseaseMap = [];
        $affectedAnimals = [];

        foreach ($animals as $animal) {
            if ($animal->treatments->count() > 0) {
                $affectedAnimals[] = $animal->animal_code;
                
                foreach ($animal->treatments as $treatment) {
                    $diagnosis = $treatment->diagnosis ?? 'Unknown';
                    
                    if (!isset($diseaseMap[$diagnosis])) {
                        $diseaseMap[$diagnosis] = [
                            'count' => 0,
                            'animals' => []
                        ];
                    }
                    
                    $diseaseMap[$diagnosis]['count']++;
                    $diseaseMap[$diagnosis]['animals'][] = $animal->animal_code;
                }
            }
        }

        $outbreaks = [];
        foreach ($diseaseMap as $diagnosis => $data) {
            if ($data['count'] >= $threshold) {
                $outbreaks[] = [
                    'diagnosis' => $diagnosis,
                    'affected_count' => $data['count'],
                    'affected_animals' => array_unique($data['animals']),
                    'alert_level' => $data['count'] >= $threshold * 2 ? 'high' : 'medium'
                ];
            }
        }

        return response()->json([
            'has_outbreak' => count($outbreaks) > 0,
            'total_affected_animals' => count(array_unique($affectedAnimals)),
            'outbreaks' => $outbreaks,
            'period_days' => $days,
            'threshold' => $threshold
        ]);
    }

    // FINANCIAL CALCULATIONS

    public function calculateLifetimeCost($id, Request $request)
    {
        $animal = Livestock::findOrFail($id);
        $endDate = $request->get('up_to_date', now());
        $startDate = $animal->purchase_date ?? $animal->birth_date;

        // Purchase cost
        $purchaseCost = $animal->purchase_price ?? 0;

        // Feed cost
        $feedCost = $animal->feedAllocations()
            ->whereBetween('date', [$startDate, $endDate])
            ->with('feed')
            ->get()
            ->sum(function($allocation) {
                return ($allocation->feed->cost_per_unit ?? 0) * $allocation->quantity;
            });

        // Health/veterinary cost
        $healthCost = \App\Models\Livestock\Treatment::where('animal_id', $animal->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('cost');

        $healthCost += \App\Models\Livestock\Livestock\AnimalHealthRecord::where('animal_id', $animal->id)
            ->whereBetween('administered_date', [$startDate, $endDate])
            ->sum('cost');

        // Other expenses linked to this animal
        $otherExpenses = \App\Models\Core\Expense::where('related_entity_type', 'livestock')
            ->where('related_entity_id', $animal->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->sum('amount');

        $totalCost = $purchaseCost + $feedCost + $healthCost + $otherExpenses;

        return response()->json([
            'purchase_cost' => round($purchaseCost, 2),
            'feed_cost' => round($feedCost, 2),
            'health_cost' => round($healthCost, 2),
            'other_expenses' => round($otherExpenses, 2),
            'total_lifetime_cost' => round($totalCost, 2),
            'days_owned' => $startDate->diffInDays($endDate),
            'daily_cost' => round($totalCost / max(1, $startDate->diffInDays($endDate)), 2)
        ]);
    }

    public function calculateLifetimeProfit($id)
    {
        $animal = Livestock::findOrFail($id);

        if ($animal->status !== 'sold') {
            return response()->json(['error' => 'Animal has not been sold'], 400);
        }

        $sale = $animal->sales()->latest()->first();
        if (!$sale) {
            return response()->json(['error' => 'No sale record found'], 404);
        }

        $costResponse = $this->calculateLifetimeCost($id, new Request(['up_to_date' => $sale->sale_date]));
        $costs = json_decode($costResponse->content(), true);
        $salePrice = $sale->sale_price;
        $profit = $salePrice - $costs['total_lifetime_cost'];

        return response()->json([
            'sale_price' => round($salePrice, 2),
            'total_cost' => $costs['total_lifetime_cost'],
            'profit' => round($profit, 2),
            'profit_margin' => $salePrice > 0 ? round(($profit / $salePrice) * 100, 2) : 0,
            'roi' => $costs['total_lifetime_cost'] > 0 ? round(($profit / $costs['total_lifetime_cost']) * 100, 2) : 0,
            'sale_date' => $sale->sale_date->format('Y-m-d'),
            'days_owned' => $costs['days_owned']
        ]);
    }

    public function recordSale($id, Request $request)
    {
        $request->validate([
            'sale_date' => 'required|date',
            'buyer_name' => 'required|string',
            'sale_price' => 'required|numeric|min:0'
        ]);

        $animal = Livestock::findOrFail($id);
        $user = Auth::user();

        // Create sale record
        $sale = \App\Models\Livestock\Livestock\AnimalSale::create([
            'animal_id' => $animal->id,
            'sale_date' => $request->sale_date,
            'buyer_name' => $request->buyer_name,
            'sale_price' => $request->sale_price,
            'notes' => $request->notes
        ]);

        // Update livestock status
        $animal->update(['status' => 'sold']);

        // Create income entry
        \App\Models\Core\Income::create([
            'business_id' => $animal->business_id,
            'branch_id' => $animal->branch_id,
            'date' => $request->sale_date,
            'category' => 'livestock_sale',
            'amount' => $request->sale_price,
            'source' => $request->buyer_name,
            'description' => "Sale of {$animal->species} - {$animal->animal_code}",
            'related_entity_type' => 'livestock',
            'related_entity_id' => $animal->id,
            'recorded_by' => $user->id
        ]);

        // Calculate profit
        $profitResponse = $this->calculateLifetimeProfit($id);
        $profitData = json_decode($profitResponse->content(), true);

        return response()->json([
            'sale' => $sale,
            'profit_analysis' => $profitData
        ], 201);
    }

    public function calculateBatchProfit(Request $request)
    {
        $request->validate([
            'batch_id' => 'required|exists:batches,id'
        ]);

        $batchId = $request->batch_id;
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $animals = Livestock::where('batch_id', $batchId)->get();

        $totalCost = 0;
        $totalRevenue = 0;
        $soldCount = 0;

        foreach ($animals as $animal) {
            $costResponse = $this->calculateLifetimeCost($animal->id, new Request(['up_to_date' => $endDate]));
            $costs = json_decode($costResponse->content(), true);
            $totalCost += $costs['total_lifetime_cost'];

            if ($animal->status === 'sold') {
                $sale = $animal->sales()->latest()->first();
                if ($sale) {
                    $totalRevenue += $sale->sale_price;
                    $soldCount++;
                }
            }
        }

        $profit = $totalRevenue - $totalCost;

        return response()->json([
            'batch_id' => $batchId,
            'total_animals' => $animals->count(),
            'sold_animals' => $soldCount,
            'active_animals' => $animals->where('status', 'active')->count(),
            'total_cost' => round($totalCost, 2),
            'total_revenue' => round($totalRevenue, 2),
            'profit' => round($profit, 2),
            'profit_margin' => $totalRevenue > 0 ? round(($profit / $totalRevenue) * 100, 2) : 0,
            'cost_per_animal' => $animals->count() > 0 ? round($totalCost / $animals->count(), 2) : 0,
            'revenue_per_sold_animal' => $soldCount > 0 ? round($totalRevenue / $soldCount, 2) : 0
        ]);
    }}
