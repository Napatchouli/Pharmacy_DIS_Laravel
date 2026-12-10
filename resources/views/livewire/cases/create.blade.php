<div class="dis-app-page" data-ui>
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">ส่งคำขอ Consult</p>
            <h1>อธิบายข้อมูล</h1>
            <p class="dis-lede">ทีม DIS จะเห็นเคสนี้ในคิวรับงาน และคุณจะติดตามรายละเอียดได้จากพื้นที่ส่วนตัว</p>
        </div>
        <a class="dis-secondary-button" href="{{ route('cases.index') }}">กลับรายการเคส</a>
    </header>

    <section class="dis-form-panel">
        <div class="dis-warning" role="note">
            <strong>ก่อนส่งข้อมูล</strong>
            <span>ห้ามใส่ชื่อผู้ป่วย HN เลขบัตรประชาชน หรือเอกสารที่ระบุตัวบุคคล ให้ใช้เฉพาะบริบทจำเป็น เช่น อายุ น้ำหนัก และผลตรวจ</span>
        </div>

        <form wire:submit="submit" class="dis-form">
            <label>หัวข้อ
                <input wire:model="subject" data-validation-field="subject" type="text" maxlength="160" placeholder="เช่น ขอคำแนะนำการปรับขนาดยา" />
                @error('subject') <span class="dis-error">{{ $message }}</span> @enderror
            </label>
            <label>คำถาม
                <textarea wire:model="question" data-validation-field="question" rows="7" maxlength="10000" placeholder="อธิบายคำถามที่ต้องการให้ทีม DIS ช่วยตอบ"></textarea>
                @error('question') <span class="dis-error">{{ $message }}</span> @enderror
            </label>
            <label>ข้อมูลอื่นๆ <span class="dis-field-note">ไม่บังคับ</span>
                <textarea wire:model="context" data-validation-field="context" rows="5" maxlength="10000" placeholder="เช่น อายุ น้ำหนัก โรคร่วม ผลตรวจ หรือยาที่ใช้อยู่ โดยไม่ระบุตัวผู้ป่วย"></textarea>
                @error('context') <span class="dis-error">{{ $message }}</span> @enderror
            </label>
            <fieldset class="dis-priority-fieldset">
                <legend>ระดับความเร่งด่วน</legend>
                <div class="dis-priority-toggle-group" role="radiogroup" aria-label="ระดับความเร่งด่วน">
                    <label class="dis-priority-toggle dis-priority-toggle--normal {{ $priority === 'normal' ? 'is-selected' : '' }}">
                        <input wire:model.live="priority" data-validation-field="priority" type="radio" name="priority" value="normal" />
                        <x-heroicon-o-check class="dis-priority-toggle__icon" aria-hidden="true" />
                        <span class="dis-priority-toggle__copy"><strong>ปกติ</strong><small>เข้าคิวตามลำดับงาน</small></span>
                    </label>
                    <label class="dis-priority-toggle dis-priority-toggle--urgent {{ $priority === 'urgent' ? 'is-selected' : '' }}">
                        <input wire:model.live="priority" data-validation-field="priority" type="radio" name="priority" value="urgent" />
                        <x-heroicon-o-check class="dis-priority-toggle__icon" aria-hidden="true" />
                        <span class="dis-priority-toggle__copy"><strong>เร่งด่วน</strong><small>ช่วยให้ทีมเห็นความสำคัญ แต่ไม่รับประกันเวลาตอบ</small></span>
                    </label>
                </div>
            </fieldset>
            <p class="dis-contact-note">หากเร่งด่วน รบกวนติดต่อผ่านโทรศัพท์สายใน</p>
            <label>ไฟล์แนบ <span class="dis-field-note">PDF, JPEG หรือ PNG · ไม่เกิน 10 MB ต่อไฟล์ · สูงสุด 5 ไฟล์</span>
                <input wire:model="files" data-validation-field="files" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple aria-describedby="case-file-help" />
                <span id="case-file-help" class="dis-field-note">ไฟล์จะถูกเก็บในพื้นที่ส่วนตัวและใช้สิทธิ์เดียวกับเคส</span>
                @error('files') <span class="dis-error">{{ $message }}</span> @enderror
                @error('files.*') <span class="dis-error">{{ $message }}</span> @enderror
            </label>
            <div class="dis-form-actions"><button class="dis-primary-button" type="submit">ส่งขอ Consult</button></div>
        </form>
    </section>
</div>
