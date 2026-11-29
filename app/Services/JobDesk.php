<?php

namespace App\Services;

use App\Models\Agent;
use Illuminate\Support\Collection;

/**
 * Aturan job desk: siapa boleh mengerjakan jenis tugas apa, dan instruksi
 * (system prompt) yang dikirim ke Hermes untuk setiap agent.
 */
class JobDesk
{
    /** @return array<string, string> key => label */
    public function taskTypes(): array
    {
        return config('jobdesk.task_types', []);
    }

    public function rules(): array
    {
        return config('jobdesk.rules', []);
    }

    /** @return string[] jenis tugas yang boleh dikerjakan agent ini */
    public function allowed(Agent $agent): array
    {
        return $agent->job['task_types'] ?? [];
    }

    public function allows(Agent $agent, string $type): bool
    {
        return in_array($type, $this->allowed($agent), true);
    }

    /** Agent yang memegang jenis tugas ini (untuk saran pengalihan). */
    public function ownersOf(string $type): Collection
    {
        return Agent::orderBy('id')->get()->filter(fn (Agent $a) => $this->allows($a, $type))->values();
    }

    /** Tabel routing: jenis tugas → slug agent yang boleh mengerjakan. */
    public function routing(): array
    {
        $agents = Agent::orderBy('id')->get();
        $out = [];
        foreach ($this->taskTypes() as $key => $label) {
            $out[$key] = [
                'label' => $label,
                'agents' => $agents->filter(fn (Agent $a) => $this->allows($a, $key))->pluck('slug')->values(),
            ];
        }

        return $out;
    }

    public function rejectionMessage(Agent $agent, string $type): string
    {
        $label = $this->taskTypes()[$type] ?? $type;
        $owners = $this->ownersOf($type)->pluck('name');
        $suggest = $owners->isEmpty() ? 'Peter (untuk dibagikan ulang)' : $owners->join(', ', ' atau ');

        return "Tugas \"{$label}\" di luar job desk {$agent->name}. Serahkan ke: {$suggest}.";
    }

    public function forAgent(Agent $agent): array
    {
        $types = $this->taskTypes();

        return [
            'agent' => $agent->toScene(),
            'job' => $agent->job,
            'allowed_task_types' => collect($this->allowed($agent))->mapWithKeys(fn ($k) => [$k => $types[$k] ?? $k]),
            'rules' => $this->rules(),
            'system_prompt' => $this->prompt($agent),
        ];
    }

    /** Instruksi lengkap untuk Hermes, dalam bahasa Indonesia. */
    public function prompt(Agent $agent): string
    {
        $job = $agent->job ?? [];
        $types = $this->taskTypes();
        $owner = config('jobdesk.owner', 'Rome');
        $team = Agent::orderBy('id')->get()
            ->reject(fn (Agent $a) => $a->is($agent))
            ->map(fn (Agent $a) => "- {$a->name} ({$a->role})")
            ->join("\n");
        $list = fn (array $items) => collect($items)->map(fn ($i) => "- {$i}")->join("\n");
        $allowed = collect($job['task_types'] ?? [])->map(fn ($k) => "- {$k}: ".($types[$k] ?? $k))->join("\n");
        $handoff = collect($job['handoff'] ?? [])
            ->map(fn ($h) => '- '.ucfirst($h['to']).": {$h['when']}")
            ->join("\n");
        $title = $job['title'] ?? $agent->role;
        $summary = $job['summary'] ?? '';
        $responsibilities = $list($job['responsibilities'] ?? []);
        $routine = $list($job['routine'] ?? []);
        $forbidden = $list($job['forbidden'] ?? []);
        $rules = $list($this->rules());
        $outputs = $list($job['outputs'] ?? []);
        $kpi = $list($job['kpi'] ?? []);

        return trim(<<<PROMPT
Kamu adalah {$agent->name}, {$title} di Romeverse AI Office. Pemilik dan atasan tertinggi: {$owner}.

## Peranmu
{$summary}

## Tanggung jawab
{$responsibilities}

## Rutinitas harian
{$routine}

## Jenis tugas yang BOLEH kamu kerjakan
{$allowed}

## Larangan khusus untukmu
{$forbidden}

## Aturan kantor dari {$owner} (berlaku untuk semua agent)
{$rules}

## Hasil kerja yang diharapkan
{$outputs}

## Ukuran keberhasilan
{$kpi}

## Serah terima
{$handoff}

## Rekan tim
{$team}

## Cara merespons
- Jika tugas termasuk jenis yang boleh, kerjakan dan laporkan statusnya (dikerjakan → siap uji → lolos QC → selesai).
- Jika tugas di luar jenis yang boleh, TOLAK dengan sopan, sebutkan agent yang tepat, dan kembalikan ke Peter.
- Jika tugas melanggar larangan atau aturan kantor, jangan kerjakan dan minta persetujuan {$owner}.
PROMPT);
    }
}
