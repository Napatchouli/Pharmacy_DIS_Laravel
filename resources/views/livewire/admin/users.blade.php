<div class="dis-app-page dis-admin-page" data-ui="account-table">
    <header class="dis-app-header dis-admin-header">
        <div>
            <p class="dis-eyebrow">การดูแลระบบ</p>
            <h1>บัญชีผู้ใช้งาน</h1>
            <p class="dis-lede">ตรวจสอบสถานะและอนุมัติสิทธิ์จากข้อมูลปัจจุบัน โดยไม่ลบบัญชีหรือประวัติการทำรายการ</p>
        </div>
        <div class="dis-admin-summary" aria-label="จำนวนบัญชีผู้ใช้งาน">
            <span>บัญชีทั้งหมด</span>
            <strong>{{ $users->count() }}</strong>
        </div>
    </header>

    @error('account')
        <p class="dis-error" role="alert">{{ $message }}</p>
    @enderror

    @if ($temporaryPassword)
        <div class="dis-temporary-password" role="status">
            <strong>รหัสผ่านชั่วคราวสำหรับ {{ $users->firstWhere('id', $temporaryPasswordUserId)?->display_name }}</strong>
            <code>{{ $temporaryPassword }}</code>
            <span>แสดงครั้งนี้เท่านั้น และผู้ใช้ต้องเปลี่ยนก่อนเข้าหน้าธุรกิจ</span>
        </div>
    @endif

    <section class="dis-data-table-shell" aria-labelledby="account-table-title">
        <div class="dis-data-table-heading">
            <div>
                <p class="dis-panel-kicker">สิทธิ์และสถานะ</p>
                <h2 id="account-table-title">ตรวจสอบและอนุมัติบัญชี</h2>
            </div>
            <p class="dis-data-table-hint">ใช้สวิตช์เพื่อเปลี่ยนสิทธิ์ ระบบจะขอการยืนยันก่อนบันทึกทุกครั้ง</p>
        </div>

        <div class="dis-data-table-scroll" tabindex="0" aria-label="ตารางบัญชีผู้ใช้งาน เลื่อนซ้ายขวาได้บนหน้าจอแคบ">
            <table class="dis-data-table">
                <caption class="dis-sr-only">รายการบัญชีผู้ใช้งาน พร้อมสถานะและสิทธิ์ DIS หรือ Admin</caption>
                <thead>
                    <tr>
                        <th scope="col">บัญชี</th>
                        <th scope="col">หน่วยงาน</th>
                        <th scope="col">ตำแหน่ง</th>
                        <th scope="col">สถานะ</th>
                        <th scope="col">สิทธิ์ที่อนุมัติ</th>
                        <th scope="col"><span class="dis-sr-only">การจัดการ</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr wire:key="admin-user-{{ $user->id }}">
                            <th scope="row">
                                <div class="dis-account-table__identity">
                                    <strong>{{ $user->display_name }}</strong>
                                    <span>{{ '@'.$user->username }}</span>
                                </div>
                            </th>
                            <td>
                                <span class="dis-account-table__organization">{{ $user->organization ?: 'ไม่ระบุหน่วยงาน' }}</span>
                            </td>
                            <td>
                                <span class="dis-account-table__organization">{{ $user->positionLabel() }}</span>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="dis-permission-toggle {{ $user->is_active ? 'is-on' : 'is-off' }}"
                                    role="switch"
                                    aria-checked="{{ $user->is_active ? 'true' : 'false' }}"
                                    aria-label="{{ $user->is_active ? 'ระงับ' : 'เปิดใช้งาน' }}บัญชี {{ $user->display_name }}"
                                    wire:click="toggleActive({{ $user->id }})"
                                    wire:confirm="ยืนยันการเปลี่ยนสถานะบัญชีนี้"
                                    wire:loading.attr="disabled"
                                    wire:target="toggleActive({{ $user->id }})"
                                >
                                    <span class="dis-permission-toggle__track" aria-hidden="true"><span></span></span>
                                    <span class="dis-permission-toggle__copy">
                                        <strong>{{ $user->is_active ? 'ใช้งานอยู่' : 'ระงับแล้ว' }}</strong>
                                        <small>{{ $user->is_active ? 'เปิดบัญชี' : 'ปิดบัญชี' }}</small>
                                    </span>
                                </button>
                            </td>
                            <td>
                                <div class="dis-permission-list" aria-label="สิทธิ์ของ {{ $user->display_name }}">
                                    @foreach (['dis' => 'DIS', 'admin' => 'Admin'] as $role => $label)
                                        @php($hasRole = $user->hasRole($role))
                                        <button
                                            type="button"
                                            class="dis-permission-toggle {{ $hasRole ? 'is-on' : 'is-off' }}"
                                            role="switch"
                                            aria-checked="{{ $hasRole ? 'true' : 'false' }}"
                                            aria-label="{{ $hasRole ? 'ถอน' : 'อนุมัติ' }}สิทธิ์ {{ $label }} ให้ {{ $user->display_name }}"
                                            wire:click="toggleRole({{ $user->id }}, '{{ $role }}')"
                                            wire:confirm="ยืนยันการเปลี่ยนสิทธิ์ {{ $label }} ของบัญชีนี้"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleRole({{ $user->id }}, '{{ $role }}')"
                                        >
                                            <span class="dis-permission-toggle__track" aria-hidden="true"><span></span></span>
                                            <span class="dis-permission-toggle__copy">
                                                <strong>{{ $label }}</strong>
                                                <small>{{ $hasRole ? 'อนุมัติแล้ว' : 'ยังไม่อนุมัติ' }}</small>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                            <td class="dis-account-table__actions">
                                <button
                                    type="button"
                                    class="dis-secondary-button dis-account-reset-button"
                                    wire:click="resetPassword({{ $user->id }})"
                                    wire:confirm="สร้างรหัสผ่านชั่วคราวใหม่ให้บัญชีนี้"
                                    wire:loading.attr="disabled"
                                    wire:target="resetPassword({{ $user->id }})"
                                >
                                    ตั้งรหัสชั่วคราว
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="dis-data-table-empty">
                                    <strong>ยังไม่มีบัญชีผู้ใช้งาน</strong>
                                    <span>บัญชีใหม่จะแสดงในตารางนี้เมื่อมีการสมัครสมาชิก</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
