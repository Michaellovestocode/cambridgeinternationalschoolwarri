@extends('layouts.app')
@section('title', 'Entrance Exam')
@section('content')
<div class="mx-auto max-w-4xl space-y-5" x-data="{ remaining: {{ $attempt->secondsRemaining() }}, timer: null }" x-init="timer=setInterval(()=>{ if(remaining>0) remaining--; else { clearInterval(timer); document.getElementById('submit-exam').requestSubmit(); } },1000)">
    <div class="sticky top-2 z-20 flex items-center justify-between rounded-xl bg-white p-4 shadow">
        <div><h1 class="font-bold">{{ $attempt->exam->title }}</h1><p class="text-sm text-gray-500">{{ $attempt->exam->subject }}</p></div>
        <div class="font-mono text-xl font-bold text-indigo-700" x-text="Math.floor(remaining/60)+':'+String(remaining%60).padStart(2,'0')"></div>
    </div>
    <form id="submit-exam" method="POST" action="{{ route('applicant.submit-exam', $attempt) }}" class="space-y-5">
        @csrf
        @foreach($attempt->exam->questions->sortBy('order') as $index => $question)
            @php($saved = $attempt->answers->firstWhere('question_id', $question->id))
            <section class="rounded-xl bg-white p-5 shadow">
                <p class="mb-3 font-semibold">{{ $index + 1 }}. {!! $question->formattedQuestionText() !!} <span class="text-xs text-gray-500">({{ $question->marks }} marks)</span></p>
                @if($question->image_path)<img class="mb-3 max-h-64" src="{{ asset('storage/'.$question->image_path) }}" alt="Question image">@endif
                @if($question->question_type === 'multiple_choice')
                    @foreach($question->options ?? [] as $key => $option)
                        <label class="my-2 flex gap-2"><input type="radio" name="q{{ $question->id }}" value="{{ $key }}" @checked($saved?->answer_text === (string)$key) onchange="saveApplicantAnswer({{ $question->id }}, this.value)"><span>{{ $key }}. {{ $option }}</span></label>
                    @endforeach
                @elseif($question->question_type === 'fill_blank')
                    <input class="w-full rounded-lg border p-3" value="{{ $saved?->answer_text }}" onchange="saveApplicantAnswer({{ $question->id }}, this.value)" aria-label="Your answer">
                @else
                    <textarea class="w-full rounded-lg border p-3" rows="7" onchange="saveApplicantAnswer({{ $question->id }}, this.value)" aria-label="Your answer">{{ $saved?->answer_text }}</textarea>
                @endif
            </section>
        @endforeach
        <button class="rounded-lg bg-indigo-600 px-5 py-3 font-bold text-white" onclick="return confirm('Submit your entrance exam now?')">Submit exam</button>
    </form>
</div>
<script>
async function saveApplicantAnswer(questionId, answerText) {
    await fetch(@json(route('applicant.save-answer', $attempt)), {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token()),'Accept':'application/json'},body:JSON.stringify({question_id:questionId,answer_text:answerText})});
}
document.getElementById('submit-exam').addEventListener('submit', async function(event) {
    event.preventDefault();
    for (const field of this.querySelectorAll('input,textarea')) {
        if (field.type === 'radio' && !field.checked) continue;
        const id = field.name?.replace(/^q/, '');
        if (id) await saveApplicantAnswer(Number(id), field.value);
    }
    this.submit();
});
</script>
@endsection
