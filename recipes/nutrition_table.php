<div class="table-responsive">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Nutrisi</th>
                <th class="text-end">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th>Energi</th>
                <td class="text-end"><?php echo formatNumber($display_nutrition['energy_kcal']); ?> kcal</td>
            </tr>
            <tr>
                <th>Protein</th>
                <td class="text-end"><?php echo formatNumber($display_nutrition['protein_g']); ?> g</td>
            </tr>
            <tr>
                <th>Lemak</th>
                <td class="text-end"><?php echo formatNumber($display_nutrition['fat_g']); ?> g</td>
            </tr>
            <tr>
                <th>Karbohidrat</th>
                <td class="text-end"><?php echo formatNumber($display_nutrition['carbohydrate_g']); ?> g</td>
            </tr>
            <tr>
                <th>Serat</th>
                <td class="text-end"><?php echo formatNumber($display_nutrition['fiber_g']); ?> g</td>
            </tr>
            <tr>
                <th>Gula</th>
                <td class="text-end"><?php echo formatNumber($display_nutrition['sugar_g']); ?> g</td>
            </tr>
        </tbody>
    </table>
</div>











