<div class="form-grid">
    <x-field name="jumlah_tamu" label="Jumlah tamu" type="number" min="1" max="1000" required />
    <x-field name="tanggal_check_in" label="Check-in" type="date" :min="today()->toDateString()" required />
    <x-field name="tanggal_check_out" label="Check-out" type="date" :min="today()->addDay()->toDateString()" required />
    <x-field name="merokok" label="Preferensi kamar" type="select">
        <option value="0">Non-smoking</option><option value="1">Smoking</option>
    </x-field>
    <x-field name="sarapan" label="Sarapan" type="select">
        <option value="0">Tanpa sarapan</option><option value="1">Dengan sarapan</option>
    </x-field>
</div>
<x-field name="permintaan_khusus" label="Permintaan khusus" type="textarea" rows="2" maxlength="2000" />
