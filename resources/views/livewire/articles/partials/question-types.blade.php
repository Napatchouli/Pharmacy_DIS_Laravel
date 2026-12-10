<section class="dis-editor-section dis-question-type-editor" aria-labelledby="{{ $headingId }}">
    <div class="dis-detail-heading">
        <div>
            <p class="dis-eyebrow">จัดหมวดหมู่</p>
            <h2 id="{{ $headingId }}">ประเภทคำถาม</h2>
        </div>
        <x-heroicon-o-funnel class="dis-section-icon" aria-hidden="true" />
    </div>
    <p class="dis-field-note">เลือกได้หลายประเภทจากชุดเดียวกับเคส เพื่อช่วยค้นและเชื่อมโยงความรู้</p>
    <div class="dis-question-type-options" data-validation-field="selectedQuestionTypes">
        @foreach ($questionTypeOptions as $value => $label)
            <label class="dis-question-type-option">
                <input type="checkbox" wire:model.live="selectedQuestionTypes" value="{{ $value }}" />
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    @error('selectedQuestionTypes') <p class="dis-error">{{ $message }}</p> @enderror
    @error('selectedQuestionTypes.*') <p class="dis-error">{{ $message }}</p> @enderror
    @if (in_array('other', $selectedQuestionTypes, true))
        <label class="dis-question-type-other">
            รายละเอียดประเภทอื่นๆ
            <textarea wire:model.live="otherQuestionTypeDetail" data-validation-field="otherQuestionTypeDetail" rows="3" maxlength="1000" required placeholder="ระบุรายละเอียดของประเภทคำถาม"></textarea>
        </label>
        @error('otherQuestionTypeDetail') <p class="dis-error">{{ $message }}</p> @enderror
    @endif
</section>
