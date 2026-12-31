<?php
/**
 * Buttons that change the status of one active request.
 * Needs $request, $statusAction (already escaped), $statusName (form action), and $statusReturn.
 */
?>
<form method="POST" action="<?php echo $statusAction; ?>" class="btn-row">
    <?php echo BaseController::csrfField(); ?>
    <input type="hidden" name="action" value="<?php echo $statusName; ?>">
    <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">
    <?php if ($statusReturn !== ''): ?><input type="hidden" name="return" value="<?php echo $statusReturn; ?>"><?php endif; ?>
    <?php if ($request['status'] === 'Open'): ?>
        <button type="submit" name="new_status" value="In Progress" class="btn btn-white btn-sm">Donor found</button>
    <?php else: ?>
        <button type="submit" name="new_status" value="Open" class="btn btn-white btn-sm">Still need donors</button>
    <?php endif; ?>
    <button type="submit" name="new_status" value="Fulfilled" class="btn btn-green btn-sm" data-confirm="Mark request #<?php echo (int)$request['id']; ?> as fulfilled? It will be removed from the board.">Fulfilled</button>
    <button type="submit" name="new_status" value="Cancelled" class="btn btn-danger btn-sm" data-confirm="Cancel request #<?php echo (int)$request['id']; ?>? It will be removed from the board.">Cancel request</button>
</form>
