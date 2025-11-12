<?php
// This is a partial view file used for both initial load and AJAX updates.
// It expects $recentSales to be defined by the calling script (view_sales.php).

if (empty($recentSales)): ?>
    <tr>
        <td colspan="10" class="no-results">
            <i class="ri-inbox-line"></i>
            <p>No sales data available for the selected filters.</p>
        </td>
    </tr>
<?php else: ?>
    <?php 
    $totalQuantity = 0;
    $totalRevenue = 0;
    $totalGrossProfit = 0;
    $totalNetProfit = 0;
    
    foreach ($recentSales as $sale) {
        $totalQuantity += $sale['quantity_sold'];
        $totalRevenue += $sale['calculated_stock_revenue'];
        $totalGrossProfit += $sale['calculated_gross_profit'];
        $totalNetProfit += $sale['calculated_net_profit'];
    }
    ?>
    <!-- Summary Row for the current page -->
    <tr class="summary-row" style="text-align: center;">
        <td colspan="4" style="text-align: left;"><strong>Page Total</strong></td>
        <td><strong><?php echo number_format($totalQuantity); ?></strong></td>
        <td colspan="2">-</td>
        <td><strong>₱<?php echo number_format($totalRevenue, 2); ?></strong></td>
        <td class="<?php echo $totalGrossProfit >= 0 ? 'profit-positive' : 'profit-negative'; ?>"><strong><?php echo $totalGrossProfit >= 0 ? '+' : ''; ?>₱<?php echo number_format($totalGrossProfit, 2); ?></strong></td>
        <td class="<?php echo $totalNetProfit >= 0 ? 'profit-positive' : 'profit-negative'; ?>"><strong><?php echo $totalNetProfit >= 0 ? '+' : ''; ?>₱<?php echo number_format($totalNetProfit, 2); ?></strong></td>
    </tr>
    <?php foreach ($recentSales as $index => $sale): ?>
        <tr data-sales-id="<?php echo htmlspecialchars($sale['sales_id']); ?>" style="animation-delay: <?php echo $index * 0.05; ?>s;">
            <td class="font-medium">#<?php echo htmlspecialchars($sale['sales_id']); ?></td>
            <td>#<?php echo htmlspecialchars($sale['stock_id'] ?? 'N/A'); ?></td>
            <td><?php echo date('M d, Y H:i', strtotime($sale['date_of_sale'])); ?></td>
            <td><div style="font-weight: 600;"><?php echo htmlspecialchars($sale['product_name'] ?? 'N/A'); ?></div><div style="color: var(--text-secondary); font-size: 0.75rem;"><?php echo htmlspecialchars($sale['brand'] ?? 'N/A'); ?> <?php echo htmlspecialchars($sale['model'] ?? ''); ?></div></td>
            <td><?php echo htmlspecialchars($sale['quantity_sold']); ?></td>
            <td>₱<?php echo number_format($sale['product_selling_price'] ?? 0, 2); ?></td>
            <td>₱<?php echo number_format($sale['product_purchase_price'] ?? 0, 2); ?></td>
            <td class="text-center">₱<?php echo number_format($sale['calculated_stock_revenue'], 2); ?></td>
            <td class="text-center <?php echo $sale['calculated_gross_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>"><?php echo $sale['calculated_gross_profit'] > 0 ? '+' : ''; ?>₱<?php echo number_format($sale['calculated_gross_profit'], 2); ?></td>
            <td class="text-center <?php echo $sale['calculated_net_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>"><?php echo $sale['calculated_net_profit'] > 0 ? '+' : ''; ?>₱<?php echo number_format($sale['calculated_net_profit'], 2); ?></td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>