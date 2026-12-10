@if ($isDisTeam && $consultationCase->redacted_at === null)
    <div class="dis-case-tools-grid dis-case-metadata-group">
        <section class="dis-case-detail dis-editor-section dis-question-types" aria-labelledby="case-question-types-heading">
            <div class="dis-detail-heading">
                <div>
                    <h2 id="case-question-types-heading">ประเภทคำถาม</h2>
                </div>
                <x-heroicon-o-list-bullet class="dis-section-icon" aria-hidden="true" />
            </div>
            <p class="dis-field-note">เลือกได้หลายประเภท ระบบจะแสดงเป็น chips และช่วยกรองคิวเคสภายในทีม</p>
            <div class="dis-combobox" data-dis-combobox wire:ignore.self>
                <button class="dis-combobox-trigger" type="button" data-dis-combobox-trigger aria-expanded="false" aria-controls="case-question-type-options" data-validation-field="selectedQuestionTypes">
                    <span class="dis-combobox-value">
                        @forelse ($selectedQuestionTypes as $selectedType)
                            @if (isset($questionTypeOptions[$selectedType]))
                                <span class="dis-selection-chip">{{ $questionTypeOptions[$selectedType] }}</span>
                            @endif
                        @empty
                            <span class="dis-combobox-placeholder">เลือกประเภทคำถาม</span>
                        @endforelse
                    </span>
                    <x-heroicon-o-chevron-down class="dis-combobox-chevron" aria-hidden="true" />
                </button>
                <div class="dis-combobox-menu" id="case-question-type-options" data-dis-combobox-menu hidden role="listbox" aria-label="เลือกประเภทคำถาม" aria-multiselectable="true">
                    @foreach ($questionTypeOptions as $type => $label)
                        <label class="dis-combobox-option">
                            <input wire:model.live="selectedQuestionTypes" type="checkbox" value="{{ $type }}" data-validation-field="selectedQuestionTypes.{{ $loop->index }}" />
                            <span>{{ $label }}</span>
                            <x-heroicon-o-check class="dis-combobox-check" aria-hidden="true" />
                        </label>
                    @endforeach
                </div>
            </div>
            @if (in_array('other', $selectedQuestionTypes, true))
                <label class="dis-question-type-detail" data-validation-field="otherQuestionTypeDetail">รายละเอียดประเภทอื่นๆ
                    <textarea wire:model.live.debounce.300ms="otherQuestionTypeDetail" rows="3" maxlength="1000" placeholder="ระบุลักษณะคำถามเพิ่มเติม"></textarea>
                </label>
            @endif
            @error('selectedQuestionTypes.0') <p class="dis-error">กรุณาเลือกประเภทคำถามจากรายการที่กำหนด</p> @enderror
            @error('selectedQuestionTypes') <p class="dis-error">{{ $message }}</p> @enderror
            @error('otherQuestionTypeDetail') <p class="dis-error">{{ $message }}</p> @enderror
            @error('case') <p class="dis-error">{{ $message }}</p> @enderror
            <div class="dis-form-actions">
                <button class="dis-secondary-button" type="button" wire:click="saveQuestionTypes" wire:loading.attr="disabled" wire:target="saveQuestionTypes">บันทึกประเภทคำถาม</button>
            </div>
        </section>

        <section class="dis-case-detail dis-editor-section dis-keyword-tags" aria-labelledby="case-tags-heading">
            <div class="dis-detail-heading">
                <div>
                    <h2 id="case-tags-heading">Keyword tags</h2>
                </div>
                <x-heroicon-o-tag class="dis-section-icon" aria-hidden="true" />
            </div>
            <p class="dis-field-note">พิมพ์ชื่อแท็กแล้วกด Enter หรือ comma เพื่อเพิ่ม แท็กนี้มองเห็นเฉพาะทีม DIS</p>
            <form class="dis-tag-form" wire:submit.prevent="addTag">
                <div class="dis-tags-input" role="group" aria-label="Keyword tags">
                    <div class="dis-tag-list" aria-live="polite">
                        @forelse ($consultationCase->keywordTags as $tag)
                            <span class="dis-tag">
                                <a href="{{ route('tags.show', ['tag' => $tag->id]) }}" aria-label="ค้นหาจากแท็ก {{ $tag->name }}">
                                    <x-heroicon-o-tag aria-hidden="true" />
                                    <span>{{ $tag->name }}</span>
                                </a>
                                <button type="button" wire:click="removeTag({{ $tag->id }})" aria-label="ถอดแท็ก {{ $tag->name }}">
                                    <x-heroicon-o-x-mark aria-hidden="true" />
                                </button>
                            </span>
                        @empty
                            <span class="dis-field-note">ยังไม่มีแท็ก</span>
                        @endforelse
                    </div>
                    <input id="case-tag-search" data-dis-tag-input data-validation-field="tagSearch" wire:model.live.debounce.250ms="tagSearch" type="text" maxlength="120" autocomplete="off" placeholder="เพิ่มแท็ก เช่น vancomycin" />
                </div>
                <div class="dis-tag-input-footer">
                    <span class="dis-field-note">Enter หรือ comma เพื่อเพิ่มแท็ก</span>
                    <button class="dis-secondary-button" type="submit" wire:loading.attr="disabled" wire:target="addTag">เพิ่มแท็ก</button>
                </div>
                @if ($tagSearch !== '' && $tagSuggestions->isNotEmpty())
                    <div class="dis-tag-suggestions" role="listbox" aria-label="แท็กที่มีอยู่">
                        @foreach ($tagSuggestions as $suggestion)
                            <button type="button" role="option" wire:click="addTag(@js($suggestion->name))">
                                <x-heroicon-o-tag aria-hidden="true" />
                                <span>{{ $suggestion->name }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                @error('tagSearch')<p class="dis-error">{{ $message }}</p>@enderror
                @error('case')<p class="dis-error">{{ $message }}</p>@enderror
            </form>
        </section>
    </div>
@endif
