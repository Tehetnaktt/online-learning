<?php
// Fetch student's approved certificates
$certificate_stmt = $conn->prepare("
    SELECT c.*, co.Co_ClassName, co.Co_id
    FROM certificates c
    JOIN courses co ON c.Co_id = co.Co_id
    WHERE c.St_id = ? AND c.Cert_Status = 'Approved'
    ORDER BY c.issue_date DESC
");
$certificate_stmt->bind_param("i", $student_id);
$certificate_stmt->execute();
$certificates = $certificate_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$certificate_stmt->close();
?>

<!-- Certificates Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-award-fill text-warning me-2"></i>
                    My Certificates
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($certificates)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-award text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">No certificates earned yet. Complete your courses to earn certificates!</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($certificates as $cert): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 border-success">
                                    <div class="card-body text-center">
                                        <i class="bi bi-award-fill text-success mb-3" style="font-size: 2.5rem;"></i>
                                        <h6 class="card-title"><?= htmlspecialchars($cert['Co_ClassName']) ?></h6>
                                        <p class="card-text small text-muted">
                                            Certificate #: <?= htmlspecialchars($cert['certificate_number']) ?><br>
                                            Issued: <?= date('M d, Y', strtotime($cert['issue_date'])) ?>
                                        </p>
                                        <a href="download_my_certificate.php?course_id=<?= $cert['Co_id'] ?>" 
                                           class="btn btn-success btn-sm">
                                            <i class="bi bi-download me-1"></i>
                                            Download Certificate
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div> 