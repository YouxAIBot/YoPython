{{--
    Preview soal untuk admin (FR-A-33). Bentuk soal sama dengan yang diterima aplikasi (questionPayload),
    ditambah kunci jawaban dan penjelasan. Semua teks dicetak lewat {{ }} sehingga di-escape (aman dari XSS).
--}}
@php
    $typeLabels = \App\Models\Question::TYPES;
    $codeBox = 'background:#0f1720;color:#e6edf3;border-radius:10px;padding:12px 14px;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;line-height:1.6;white-space:pre;overflow-x:auto';
    $chip = 'display:inline-block;font-size:11px;padding:2px 8px;border-radius:999px;margin-left:6px';
    $ok = 'border:1.5px solid #16a34a;background:#f0fdf4';
    $idle = 'border:1px solid #d4d4d8;background:#fff';
    $wrongNotes = $record->wrong_notes ?? [];
@endphp

<div style="display:flex;flex-direction:column;gap:14px;color:#18181b">
    <div style="font-size:12px;color:#71717a">
        {{ $typeLabels[$question['type']] ?? $question['type'] }}
        <span style="{{ $chip }};background:{{ $record->status === 'published' ? '#dcfce7' : '#f4f4f5' }}">{{ $record->status }}</span>
    </div>

    <div style="font-size:18px;font-weight:600">{{ $question['prompt'] }}</div>

    @isset($question['target_output'])
        <div style="background:#f0fdf4;border-radius:10px;padding:10px 14px;display:flex;gap:12px">
            <span style="font-size:13px;font-weight:600;color:#166534">Target output</span>
            <span style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;white-space:pre">{{ $question['target_output'] }}</span>
        </div>
    @endisset

    @if ($question['type'] === 'parsons')
        @if (count($question['fixed_top']))
            <div style="{{ $codeBox }}">{{ implode("\n", $question['fixed_top']) }}</div>
        @endif
        <div style="font-size:13px;color:#52525b">Urutan yang benar:</div>
        <div style="{{ $codeBox }}">@foreach ($solution['order'] as $i){{ $question['bank'][$i] ?? '?' }}
@endforeach</div>
        @php $distractors = array_diff_key($question['bank'], array_flip($solution['order'])); @endphp
        @if (count($distractors))
            <div style="font-size:13px;color:#52525b">Baris pengecoh (tidak dipakai):
                @foreach ($distractors as $line)
                    <code style="background:#f4f4f5;padding:1px 6px;border-radius:6px;margin-right:4px">{{ $line }}</code>
                @endforeach
            </div>
        @endif
    @elseif (in_array($question['type'], \App\Models\Question::TYPED_TYPES, true))
        @if (count($question['starter']))
            <div style="font-size:13px;color:#52525b">{{ $question['type'] === 'fix_code' ? 'Kode salah yang harus diperbaiki:' : 'Kode awal di editor:' }}</div>
            <div style="{{ $codeBox }}">{{ implode("\n", $question['starter']) }}</div>
        @endif
        <div style="font-size:13px;color:#52525b">Contoh jawaban (kode lain juga benar kalau hasilnya sama dan instruksi soal diikuti):</div>
        @foreach ($record->accepted_answers ?? [] as $i => $answer)
            <div style="border-radius:10px;padding:10px 12px;{{ $i === 0 ? $ok : $idle }}">
                <code style="white-space:pre-wrap">{{ $answer }}</code>
                @if ($i === 0)
                    <span style="{{ $chip }};background:#16a34a;color:#fff">contoh di aplikasi</span>
                @endif
            </div>
        @endforeach
    @else
        <div style="{{ $codeBox }}">@foreach ($question['code'] as $n => $line)<span style="{{ isset($solution['line']) && $solution['line'] === $n ? 'background:#7f1d1d;display:inline-block;width:100%' : '' }}"><span style="color:#6b7280">{{ $n + 1 }}  </span>{{ $line }}</span>
@endforeach</div>

        @if ($question['type'] === 'spot_bug')
            <div style="font-size:13px;color:#52525b">Baris bermasalah: <b>{{ $solution['line'] + 1 }}</b>. Pilihan perbaikan:</div>
        @endif

        <div style="display:flex;flex-direction:column;gap:8px">
            @foreach ($question['choices'] as $i => $choice)
                <div style="border-radius:10px;padding:10px 12px;{{ $i === $solution['choice'] ? $ok : $idle }}">
                    <code style="white-space:pre-wrap">{{ $choice }}</code>
                    @if ($i === $solution['choice'])
                        <span style="{{ $chip }};background:#16a34a;color:#fff">kunci</span>
                    @elseif (filled($wrongNotes[$i] ?? null))
                        <div style="font-size:12px;color:#b91c1c;margin-top:4px">{{ $wrongNotes[$i] }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if (filled($record->correct_note))
        <div style="font-size:13px;border-left:3px solid #16a34a;padding-left:10px">
            <b>Penjelasan saat benar:</b> {{ $record->correct_note }}
        </div>
    @endif
    @if (filled($record->wrong_note))
        <div style="font-size:13px;border-left:3px solid #dc2626;padding-left:10px">
            <b>Penjelasan saat salah:</b> {{ $record->wrong_note }}
        </div>
    @endif
</div>
