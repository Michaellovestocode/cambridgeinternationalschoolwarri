@extends('layouts.app')

@section('title', 'Manage Questions')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-lg shadow p-6">
        @if(session('success'))
            <div class="mb-4 rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ session('error') }}</div>
        @endif
        <div class="flex justify-between items-start mb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $exam->title }}</h2>
                <p class="text-gray-600">{{ $exam->subject }} - {{ $exam->duration_minutes }} minutes</p>
            </div>
            <a href="{{ route('admin.exams') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded">
                Back to Exams
            </a>
        </div>
        <div class="grid grid-cols-4 gap-4 text-sm">
            <div>
                <span class="text-gray-600">Total Questions:</span>
                <p class="font-semibold text-lg">{{ $exam->questions->count() }}</p>
            </div>
            <div>
                <span class="text-gray-600">Total Marks:</span>
                <p class="font-semibold text-lg">{{ $exam->questions->sum('marks') }} / {{ $exam->total_marks }}</p>
            </div>
            <div>
                <span class="text-gray-600">Status:</span>
                <p class="font-semibold text-lg">
                    @if($exam->questions->sum('marks') == $exam->total_marks)
                    <span class="text-green-600">✓ Complete</span>
                    @else
                    <span class="text-yellow-600">⚠ Incomplete</span>
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6" x-data="{ open: {{ old('body') ? 'true' : 'false' }} }">
        <button type="button"
                @click="open = !open"
                class="w-full flex items-center justify-between text-left">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Passages / Stories</h3>
                <p class="text-sm text-gray-500 mt-1">Use this only for comprehension passages, stories, poems, or extracts with follow-up questions.</p>
            </div>
            <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg text-sm font-semibold">
                <span x-show="!open">Open</span>
                <span x-show="open">Hide</span>
            </span>
        </button>

        <div x-show="open" class="mt-5">
        <form action="{{ route('admin.exam.passage.store', $exam->id) }}" method="POST" class="space-y-4 mb-6">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Passage Title <span class="text-gray-500">(Optional)</span></label>
                <input type="text" name="title" value="{{ old('title') }}"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                       placeholder="Example: Passage A, Comprehension Story, Section B">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Passage Text *</label>
                @include('admin.exams.partials.rich-question-editor', [
                    'name' => 'body',
                    'value' => old('body'),
                    'placeholder' => 'Paste the story, poem, extract, or comprehension passage here'
                ])
            </div>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold">
                Add Passage
            </button>
        </form>

        @if($exam->passages->count() > 0)
        <div class="space-y-4">
            @foreach($exam->passages as $passage)
            <div class="border rounded-lg p-4 bg-gray-50">
                <form action="{{ route('admin.exam.passage.update', $passage->id) }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <input type="text" name="title" value="{{ old('title', $passage->title) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                           placeholder="Passage title">
                    @include('admin.exams.partials.rich-question-editor', [
                        'name' => 'body',
                        'value' => old('body', $passage->body),
                        'placeholder' => 'Passage text'
                    ])
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold text-sm">
                        Save Passage
                    </button>
                </form>
                <form action="{{ route('admin.exam.passage.delete', $passage->id) }}" method="POST"
                      onsubmit="return confirm('Delete this passage? Its questions will become standalone.')" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-700 px-4 py-2 rounded-lg font-semibold text-sm">
                        Delete Passage
                    </button>
                </form>
                <p class="text-xs text-gray-500 mt-3">{{ $passage->questions->count() }} attached {{ Str::plural('question', $passage->questions->count()) }}</p>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-sm text-gray-500">No passages yet. Add one when a story or comprehension text has multiple follow-up questions.</p>
        @endif
        </div>
    </div>

    @if($exam->questions->sum('marks') < $exam->total_marks)
    <section class="bg-white rounded-lg shadow p-6" id="bulk-objective-import">
        <div class="mb-4">
            <h3 class="text-xl font-bold text-gray-800">Upload or paste a complete exam</h3>
            <p class="mt-1 text-sm text-gray-600">The importer arranges objective questions with answer keys and theory questions with their subparts. Review every question and its marks before saving.</p>
        </div>

        @if($errors->has('questions'))
            <div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-bold">The questions were not saved.</p>
                @foreach($errors->get('questions') as $error)<p class="mt-1">{{ $error }}</p>@endforeach
            </div>
        @endif

        <form id="bulk-objective-form" action="{{ route('admin.exam.questions.bulk-import', $exam->id) }}" method="POST" class="space-y-4">
            @csrf
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <label for="objective-document" class="mb-2 block text-sm font-semibold text-gray-800">Or upload a question document</label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input id="objective-document" type="file" accept=".docx,.txt"
                        class="w-full rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm">
                    <button id="upload-objective-document" type="button"
                        data-url="{{ route('admin.exam.questions.read-document', $exam->id) }}"
                        class="shrink-0 rounded-lg bg-blue-600 px-5 py-2 font-semibold text-white hover:bg-blue-700 disabled:cursor-wait disabled:opacity-60">
                        Upload and arrange
                    </button>
                </div>
                <p class="mt-2 text-xs text-gray-600">Word (.docx) or UTF-8 text (.txt), up to 10 MB. Use SECTION A for objective questions with A–D choices and answer keys, then SECTION B for theory questions. Questions are reviewed before saving.</p>
                <p id="objective-document-status" role="status" aria-live="polite" class="mt-2 hidden text-sm"></p>
            </div>

            <div>
                <label for="objective-source" class="mb-2 block text-sm font-semibold text-gray-700">Paste the full question set</label>
                <textarea id="objective-source" name="source_text" rows="10" maxlength="200000" required
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 font-mono text-sm focus:border-green-500 focus:ring-green-500"
                    placeholder="SECTION A - OBJECTIVE&#10;1. Question text?&#10;A. First choice&#10;B. Second choice&#10;C. Third choice&#10;D. Fourth choice&#10;Answer: B&#10;&#10;SECTION B - THEORY&#10;1. Explain your answer.&#10;a. First part&#10;b. Second part">{{ old('source_text') }}</textarea>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="w-full sm:w-48">
                    <label for="bulk-default-marks" class="mb-1 block text-sm font-semibold text-gray-700">Default marks per question</label>
                    <input id="bulk-default-marks" type="number" min="0.01" max="1000" step="0.01" value="1" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                </div>
                <button id="parse-objective-questions" type="button" class="rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white hover:bg-blue-700">Arrange questions</button>
                <p class="text-xs text-gray-500">Exam marks remaining: {{ rtrim(rtrim(number_format((float) $exam->total_marks - (float) $exam->questions->sum('marks'), 2, '.', ''), '0'), '.') }}</p>
            </div>

            <div id="objective-parse-status" aria-live="polite" class="hidden rounded-lg p-4 text-sm"></div>
            <div id="objective-question-preview" class="space-y-3"></div>

            <button id="save-bulk-objective-questions" type="submit" disabled class="hidden rounded-lg bg-green-600 px-6 py-3 font-bold text-white enabled:hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50">
                Save all arranged questions
            </button>
        </form>
    </section>

    <script>
    (() => {
        const form = document.getElementById('bulk-objective-form');
        if (!form) return;

        const source = document.getElementById('objective-source');
        const parseButton = document.getElementById('parse-objective-questions');
        const defaultMarks = document.getElementById('bulk-default-marks');
        const preview = document.getElementById('objective-question-preview');
        const status = document.getElementById('objective-parse-status');
        const saveButton = document.getElementById('save-bulk-objective-questions');
        const documentInput = document.getElementById('objective-document');
        const uploadButton = document.getElementById('upload-objective-document');
        const documentStatus = document.getElementById('objective-document-status');
        const restoredQuestions = @json(old('questions', []));
        let readyToSave = false;

        const setStatus = (message, isError = false) => {
            status.textContent = message;
            status.className = `rounded-lg p-4 text-sm ${isError ? 'border border-red-300 bg-red-50 text-red-800' : 'border border-emerald-300 bg-emerald-50 text-emerald-800'}`;
        };

        const makeInput = (label, name, value, type = 'text') => {
            const wrap = document.createElement('label');
            wrap.className = 'block min-w-0';
            const caption = document.createElement('span');
            caption.className = 'mb-1 block text-xs font-bold text-gray-600';
            caption.textContent = label;
            const input = document.createElement(type === 'textarea' ? 'textarea' : 'input');
            input.name = name;
            input.value = value ?? '';
            input.required = true;
            input.className = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-green-500 focus:ring-green-500';
            if (type === 'number') {
                input.type = 'number';
                input.min = '0.01';
                input.max = '1000';
                input.step = '0.01';
            }
            if (type === 'textarea') {
                input.rows = 2;
            }
            wrap.append(caption, input);
            return wrap;
        };

        const renderQuestions = (questions, issues = []) => {
            preview.replaceChildren();
            saveButton.disabled = true;
            saveButton.classList.add('hidden');
            readyToSave = false;

            questions.forEach((question, index) => {
                const card = document.createElement('fieldset');
                card.className = 'rounded-xl border border-gray-200 bg-gray-50 p-4';
                const legend = document.createElement('legend');
                legend.className = 'px-2 font-bold text-gray-800';
                legend.textContent = `${question.question_type === 'theory' ? 'Theory' : 'Objective'} question ${index + 1}`;
                card.appendChild(legend);

                const type = document.createElement('input');
                type.type = 'hidden';
                type.name = `questions[${index}][question_type]`;
                type.value = question.question_type || 'multiple_choice';
                card.appendChild(type);
                const questionInput = makeInput('Question', `questions[${index}][question_text]`, question.question_text, 'textarea');
                card.appendChild(questionInput);

                if (type.value === 'multiple_choice') {
                    const options = document.createElement('div');
                    options.className = 'mt-3 grid gap-3 md:grid-cols-2';
                    ['A', 'B', 'C', 'D'].forEach((letter) => {
                        options.appendChild(makeInput(`Option ${letter}`, `questions[${index}][options][${letter}]`, question.options?.[letter]));
                    });
                    card.appendChild(options);

                    const answerLabel = document.createElement('label');
                    answerLabel.className = 'mt-3 block';
                    const answerCaption = document.createElement('span');
                    answerCaption.className = 'mb-1 block text-xs font-bold text-gray-600';
                    answerCaption.textContent = question.correct_answer ? 'Correct answer — verify or change' : 'Choose the correct answer';
                    const answer = document.createElement('select');
                    answer.name = `questions[${index}][correct_answer]`;
                    answer.required = true;
                    answer.className = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm';
                    const unset = document.createElement('option');
                    unset.value = '';
                    unset.textContent = 'Choose the correct answer';
                    unset.selected = !question.correct_answer;
                    answer.appendChild(unset);
                    ['A', 'B', 'C', 'D'].forEach((letter) => {
                        const option = document.createElement('option');
                        option.value = letter;
                        option.textContent = letter;
                        option.selected = letter === question.correct_answer;
                        answer.appendChild(option);
                    });
                    answerLabel.append(answerCaption, answer);
                    card.appendChild(answerLabel);
                } else {
                    const note = document.createElement('p');
                    note.className = 'mt-2 text-sm font-semibold text-violet-800';
                    note.textContent = 'Teacher-marked theory question. Check that section instructions and subparts are included.';
                    card.appendChild(note);
                }

                const marks = makeInput('Marks', `questions[${index}][marks]`, question.marks ?? defaultMarks.value, 'number');
                marks.classList.add('mt-3', 'max-w-[180px]');
                card.appendChild(marks);
                preview.appendChild(card);
            });

            if (issues.length) {
                const list = document.createElement('ul');
                list.className = 'mt-2 list-inside list-disc';
                issues.forEach((issue) => {
                    const item = document.createElement('li');
                    item.textContent = issue;
                    list.appendChild(item);
                });
                status.replaceChildren();
                const heading = document.createElement('p');
                heading.textContent = `${questions.length} question(s) arranged. ${issues.length} source line(s) need attention; review the highlighted items and correct them in the source before arranging again.`;
                status.append(heading, list);
                status.className = 'rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900';
            }

            if (!questions.length) {
                setStatus('No objective or theory questions were arranged. Check that the document has SECTION A and SECTION B headings.', true);
                return;
            }

            const hasUnselectedAnswer = questions.some((question) => question.question_type === 'multiple_choice' && !question.correct_answer);
            readyToSave = questions.length > 0 && !hasUnselectedAnswer;
            saveButton.disabled = !readyToSave;
            saveButton.classList.toggle('hidden', !questions.length);
            const objectiveCount = questions.filter((question) => question.question_type === 'multiple_choice').length;
            const theoryCount = questions.length - objectiveCount;
            if (issues.length) {
                const note = document.createElement('p');
                note.className = 'mt-2 font-semibold';
                note.textContent = 'The arranged questions can be saved once every objective answer is selected. Unarranged source lines are listed above.';
                status.appendChild(note);
            } else {
                setStatus(`${objectiveCount} objective and ${theoryCount} theory question(s) arranged. Review question text, answer keys, subparts, and marks before saving.`);
                if (hasUnselectedAnswer) status.textContent += ' Select a correct answer for every objective question to enable saving.';
            }
            preview.addEventListener('change', () => {
                const answersComplete = [...preview.querySelectorAll('select[name$="[correct_answer]"]')].every((select) => select.value);
                readyToSave = questions.length > 0 && answersComplete;
                saveButton.disabled = !readyToSave;
            });
        };

        const parseSource = () => {
            const text = source.value.replace(/\u00a0/g, ' ').replace(/\r\n?/g, '\n');
            const issues = [];
            const questions = [];
            const lines = text.split('\n');
            const sectionA = lines.findIndex((line) => /^\s*SECTION\s+A\b/i.test(line));
            const sectionB = lines.findIndex((line) => /^\s*SECTION\s+B\b/i.test(line));
            const hasSections = sectionA >= 0 || sectionB >= 0;
            const objectiveStart = sectionA >= 0 ? sectionA + 1 : 0;
            const objectiveEnd = sectionB >= 0 ? sectionB : lines.length;
            const objectiveLines = sectionA >= 0
                ? lines.slice(objectiveStart, objectiveEnd)
                : (sectionB >= 0 ? [] : lines);
            const answerInstruction = sectionB >= 0 ? lines[sectionB].replace(/^\s*SECTION\s+B\s*/i, '').trim() : '';
            const theoryLines = sectionB >= 0 ? lines.slice(sectionB + 1) : [];

            // Word often extracts each question, option, and answer as separate paragraphs.
            // Join paragraphs into a question block until its answer key appears.
            const objectiveBlocks = [];
            let objectiveBuffer = [];
            objectiveLines.forEach((rawLine) => {
                const line = rawLine.trim();
                if (!line || /^\(?\s*ANSWER\s+ALL\b/i.test(line)) return;
                objectiveBuffer.push(line);
                if (/\b(?:Correct\s+Answer|Answer|Ans\.?|Key)\s*[:\-]?\s*\(?\s*[A-D]\s*\)?[.!]?\s*$/i.test(line)) {
                    objectiveBlocks.push(objectiveBuffer.join(' '));
                    objectiveBuffer = [];
                }
            });
            if (objectiveBuffer.length) objectiveBlocks.push(objectiveBuffer.join(' '));

            let objectiveNumber = 0;
            objectiveBlocks.forEach((chunk) => {
                    const bodyText = chunk.replace(/^\d+\s*[.)]\s*/, '').trim();
                    const answerMatch = bodyText.match(/\b(?:Correct\s+Answer|Answer|Ans\.?|Key)\s*[:\-]?\s*\(?\s*([A-D])\s*\)?[.!]?\s*$/i);
                    objectiveNumber++;
                    const answer = answerMatch ? answerMatch[1].toUpperCase() : '';
                    const body = (answerMatch ? bodyText.slice(0, answerMatch.index) : bodyText).trim();
                    const collectMarkers = (pattern) => [...body.matchAll(pattern)].map((match) => ({
                        letter: (match[1] || match[2]).toUpperCase(),
                        index: match.index,
                        end: match.index + match[0].length,
                    }));
                    const findOptionStart = (markers) => {
                        for (let candidate = 0; candidate <= markers.length - 4; candidate++) {
                            if (markers.slice(candidate, candidate + 4).map((marker) => marker.letter).join('') === 'ABCD') return candidate;
                        }
                        return -1;
                    };
                    let markers = collectMarkers(/\(\s*([A-D])\s*\)|(?:^|\s)([A-D])\s*[.):](?=\s)/g);
                    let optionStart = findOptionStart(markers);
                    if (optionStart < 0) {
                        markers = collectMarkers(/\(\s*([A-D])\s*\)|(?:^|\s)([A-D])(?:\s*[.):])?(?=\s)/g);
                        optionStart = findOptionStart(markers);
                    }
                    if (optionStart < 0) {
                        issues.push(`Objective question ${objectiveNumber}: expected choices labelled A, B, C, and D. Put each choice on its own line or label it A. / (A).`);
                        return;
                    }
                    const choices = markers.slice(optionStart, optionStart + 4);
                    const questionText = body.slice(0, choices[0].index).replace(/^\s*[.\s]+/, '').trim();
                    const options = {};
                    choices.forEach((choice, choiceIndex) => {
                        const nextIndex = choiceIndex < 3 ? choices[choiceIndex + 1].index : body.length;
                        options[choice.letter] = body.slice(choice.end, nextIndex).replace(/^[\s.]+|[\s.]+$/g, '').trim();
                    });
                    if (!questionText || ['A', 'B', 'C', 'D'].some((letter) => !options[letter])) {
                        issues.push(`Objective question ${objectiveNumber}: question text or an option is empty.`);
                        return;
                    }
                    questions.push({ question_type: 'multiple_choice', question_text: questionText, options, correct_answer: answer, marks: defaultMarks.value || 1 });
            });

            const theory = [];
            let current = null;
            theoryLines.forEach((line) => {
                if (/^\(?\s*ANSWER\s+(ANY|ALL)\b/i.test(line)) return;
                const numbered = line.match(/^(\d+)\s*([a-z])?\s*[.)]\s*(.*)$/i);
                if (numbered) {
                    current = { number: numbered[1], parts: [] };
                    theory.push(current);
                    if (numbered[2]) current.parts.push(`${numbered[2].toLowerCase()}. ${numbered[3].trim()}`);
                    else if (numbered[3].trim()) current.parts.push(numbered[3].trim());
                    return;
                }
                const subpart = line.match(/^([a-z])\s*[.)]\s*(.*)$/i);
                if (current && subpart) {
                    current.parts.push(`${subpart[1].toLowerCase()}. ${subpart[2].trim()}`);
                } else if (current) {
                    current.parts.push(line);
                }
            });

            if (!objectiveNumber && !theory.length) {
                issues.push(hasSections
                    ? 'No questions were recognized. Check that objective questions have A–D choices and an answer key, or add numbered questions under SECTION B.'
                    : 'No questions were recognized. Add SECTION A / SECTION B headings, or include objective questions with A–D choices and an answer key.');
            }
            theory.forEach((item, index) => {
                if (!item.parts.length) {
                    issues.push(`Theory question ${item.number} has no readable question text.`);
                    return;
                }
                let questionText = item.parts.join('\n');
                if (index === 0 && answerInstruction) questionText = `SECTION B INSTRUCTIONS: ${answerInstruction}\n\n${questionText}`;
                questions.push({ question_type: 'theory', question_text: questionText, marks: defaultMarks.value || 1 });
            });

            renderQuestions(questions, issues);
        };

        parseButton.addEventListener('click', parseSource);
        uploadButton.addEventListener('click', async () => {
            if (!documentInput.files.length) {
                documentStatus.textContent = 'Choose a .docx or .txt file first.';
                documentStatus.className = 'mt-2 text-sm text-red-700';
                return;
            }

            const upload = new FormData();
            upload.append('document', documentInput.files[0]);
            upload.append('_token', form.querySelector('input[name="_token"]').value);
            uploadButton.disabled = true;
            uploadButton.textContent = 'Reading document...';
            documentStatus.textContent = '';
            documentStatus.className = 'mt-2 hidden text-sm';

            try {
                const response = await fetch(uploadButton.dataset.url, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: upload,
                });
                const result = await response.json();

                if (!response.ok) {
                    const validationErrors = Object.values(result.errors || {}).flat();
                    throw new Error(validationErrors.join(' ') || result.message || 'The document could not be read.');
                }

                source.value = result.text;
                parseSource();
                documentStatus.textContent = 'Document text loaded below. Review and arrange the questions before saving.';
                documentStatus.className = 'mt-2 text-sm text-green-700';
            } catch (error) {
                documentStatus.textContent = error.message || 'The document could not be read. Please try again.';
                documentStatus.className = 'mt-2 text-sm text-red-700';
            } finally {
                uploadButton.disabled = false;
                uploadButton.textContent = 'Upload and arrange';
            }
        });

        form.addEventListener('submit', (event) => {
            if (!readyToSave) {
                event.preventDefault();
                setStatus('Arrange and review the questions before saving.', true);
            }
        });

        if (Array.isArray(restoredQuestions) && restoredQuestions.length) {
            renderQuestions(restoredQuestions);
        }
    })();
    </script>
    @endif

    <!-- Add Question Form -->
    @if($exam->questions->sum('marks') < $exam->total_marks)
    <div class="bg-white rounded-lg shadow p-6" x-data="{ questionType: 'multiple_choice' }">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Add New Question</h3>

        @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

       <form action="{{ route('admin.exam.question.store', $exam->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Attach to Passage <span class="text-gray-500">(Optional)</span></label>
        <select name="question_passage_id"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
            <option value="">Standalone question</option>
            @foreach($exam->passages as $passage)
            <option value="{{ $passage->id }}" {{ old('question_passage_id') == $passage->id ? 'selected' : '' }}>
                {{ $passage->title ?: 'Passage ' . $loop->iteration }}
            </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Question Type *</label>
        <select name="question_type" x-model="questionType"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
            <option value="multiple_choice">Multiple Choice (A/B/C/D)</option>
            <option value="theory">Theory/Essay</option>
            <option value="coding">Coding</option>
            <option value="fill_blank">Fill in the Blank</option>
        </select>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Question Text *</label>
        @include('admin.exams.partials.rich-question-editor', ['value' => old('question_text')])
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Marks *</label>
        <input type="number" name="marks" value="{{ old('marks', 1) }}" min="0.01" step="0.01" required
               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
    </div>
    <!-- Image Upload (for all question types, especially coding/theory) -->
<div>
    <label class="block text-sm font-medium text-gray-700 mb-2">
        Reference Image <span class="text-gray-500">(Optional)</span>
    </label>
    <div x-data="{ preview: null }" class="space-y-2">
        <input type="file" 
               name="image" 
               accept="image/*"
               @change="
                   const file = $event.target.files[0];
                   if (file) {
                       const reader = new FileReader();
                       reader.onload = (e) => { preview = e.target.result };
                       reader.readAsDataURL(file);
                   }
               "
               class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-green-500">
        <p class="text-xs text-gray-500">Upload an image showing what students should design or reference. Max 5MB (JPG, PNG, GIF, WEBP)</p>

        <!-- Image Preview -->
        <div x-show="preview" class="mt-3 border rounded-lg overflow-hidden">
            <div class="bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600 flex justify-between items-center">
                <span>Preview</span>
                <button type="button" 
                        @click="preview = null; $event.target.closest('div').querySelector('input[type=file]').value = ''"
                        class="text-red-500 hover:text-red-700">Remove</button>
            </div>
            <img :src="preview" alt="Preview" class="max-h-48 w-full object-contain bg-white p-2">
        </div>
    </div>
</div>

    <!-- Multiple Choice Options -->
    <div x-show="questionType === 'multiple_choice'" class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">Options *</label>
        
        <div class="space-y-2">
            <div class="flex gap-2">
                <span class="font-bold text-gray-700 w-8">A.</span>
                <input type="text" name="options[A]" value="{{ old('options.A') }}"
                       :required="questionType === 'multiple_choice'"
                       class="flex-1 px-4 py-2 border border-gray-300 rounded-lg"
                       placeholder="Option A">
            </div>
            <div class="flex gap-2">
                <span class="font-bold text-gray-700 w-8">B.</span>
                <input type="text" name="options[B]" value="{{ old('options.B') }}"
                       :required="questionType === 'multiple_choice'"
                       class="flex-1 px-4 py-2 border border-gray-300 rounded-lg"
                       placeholder="Option B">
            </div>
            <div class="flex gap-2">
                <span class="font-bold text-gray-700 w-8">C.</span>
                <input type="text" name="options[C]" value="{{ old('options.C') }}"
                       :required="questionType === 'multiple_choice'"
                       class="flex-1 px-4 py-2 border border-gray-300 rounded-lg"
                       placeholder="Option C">
            </div>
            <div class="flex gap-2">
                <span class="font-bold text-gray-700 w-8">D.</span>
                <input type="text" name="options[D]" value="{{ old('options.D') }}"
                       :required="questionType === 'multiple_choice'"
                       class="flex-1 px-4 py-2 border border-gray-300 rounded-lg"
                       placeholder="Option D">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Correct Answer *</label>
            <select name="correct_answer"
                    :required="questionType === 'multiple_choice'"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <option value="">-- Select Correct Answer --</option>
                <option value="A" {{ old('correct_answer') == 'A' ? 'selected' : '' }}>A</option>
                <option value="B" {{ old('correct_answer') == 'B' ? 'selected' : '' }}>B</option>
                <option value="C" {{ old('correct_answer') == 'C' ? 'selected' : '' }}>C</option>
                <option value="D" {{ old('correct_answer') == 'D' ? 'selected' : '' }}>D</option>
            </select>
        </div>
    </div>

    <!-- Fill in the Blank Answer -->
    <template x-if="questionType === 'fill_blank'">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Correct Answer *</label>
            <input type="text" name="correct_answer" value="{{ old('correct_answer') }}"
                   required
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                   placeholder="Enter the correct answer (case-insensitive)">
        </div>
    </template>

    <button type="submit" 
            class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-semibold">
        Add Question
    </button>
</form>
    </div>
    @else
    <div class="rounded-lg border border-amber-300 bg-amber-50 p-5 text-amber-900">
        <h3 class="font-bold">This exam has used all its marks.</h3>
        <p class="mt-1 text-sm">To add a theory question, increase the exam total marks first. You can then add objective and theory questions to the same exam.</p>
        <a href="{{ route('admin.exam.edit', $exam->id) }}" class="mt-3 inline-block rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800">Edit exam marks</a>
    </div>
    @endif

    <!-- Questions List -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b">
            <h3 class="text-xl font-bold text-gray-800">Questions ({{ $exam->questions->count() }})</h3>
        </div>

        @php $lastPassageId = null; @endphp
        @forelse($exam->questions->sortBy('order') as $index => $question)
        @if($question->passage && $lastPassageId !== $question->question_passage_id)
        <div class="border-b p-6 bg-blue-50">
            <div class="text-xs font-bold uppercase text-blue-700 mb-2">{{ $question->passage->title ?: 'Passage' }}</div>
            <div class="prose max-w-none text-gray-800">{!! $question->passage->formattedBody() !!}</div>
        </div>
        @php $lastPassageId = $question->question_passage_id; @endphp
        @elseif(!$question->passage)
        @php $lastPassageId = null; @endphp
        @endif
        <div class="border-b p-6">
            <div class="flex justify-between items-start mb-3">
                <div class="flex items-start flex-1">
                    <span class="bg-green-600 text-white rounded-full w-8 h-8 flex items-center justify-center font-semibold mr-3 flex-shrink-0">
                        {{ $index + 1 }}
                    </span>
                    <div class="flex-1">
                        <div class="text-gray-800 font-medium mb-2">{!! $question->formattedQuestionText() !!}</div>
                        <div class="flex gap-2 text-xs">
                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded">
                                {{ ucwords(str_replace('_', ' ', $question->question_type)) }}
                            </span>
                            <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded">
                                {{ number_format((float) $question->marks, 2) }} {{ (float) $question->marks == 1.0 ? 'mark' : 'marks' }}
                            </span>
                            @if($question->passage)
                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded">
                                {{ $question->passage->title ?: 'Passage' }}
                            </span>
                            @endif
                        </div>

                        @if($question->question_type === 'multiple_choice' && $question->options)
                        <div class="mt-3 space-y-1">
                            @foreach($question->options as $key => $option)
                            <p class="text-sm {{ $key === $question->correct_answer ? 'text-green-600 font-semibold' : 'text-gray-600' }}">
                                {{ $key }}. {{ $option }}
                                @if($key === $question->correct_answer)
                                <span class="text-xs">(Correct Answer)</span>
                                @endif
                            </p>
                            @endforeach
                        </div>
                        @endif

                        @if($question->question_type === 'fill_blank')
                        <p class="text-sm text-green-600 font-semibold mt-2">
                            Answer: {{ $question->correct_answer }}
                        </p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-3 ml-4">
                    <a href="{{ route('admin.question.edit', $question->id) }}"
                       class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                        Edit
                    </a>

                    <form action="{{ route('admin.question.delete', $question->id) }}" method="POST"
                          onsubmit="return confirm('Delete this question?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-800">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="p-12 text-center">
            <div class="text-gray-400 text-6xl mb-4">❓</div>
            <p class="text-gray-600 text-lg">No questions added yet</p>
            <p class="text-gray-500 text-sm">Use the form above to add your first question</p>
        </div>
        @endforelse
    </div>

    @if($exam->questions->count() > 0)
    <div class="bg-green-50 border border-green-200 rounded-lg p-6">
        <div class="flex justify-between items-center">
            <div>
                <h4 class="font-semibold text-green-800">Exam Ready!</h4>
                <p class="text-sm text-green-600">You have {{ $exam->questions->count() }} questions totaling {{ $exam->questions->sum('marks') }} marks</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('admin.exam.results', $exam->id) }}" 
                   class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold">
                    View Results
                </a>
                <a href="{{ route('admin.exams') }}" 
                   class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-semibold">
                    Done
                </a>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
