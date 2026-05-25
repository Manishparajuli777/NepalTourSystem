<?php
session_start();
error_reporting(0);
include('../includes/config.php');

if(empty($_SESSION['alogin']))
{
    header('location:index.php');
}
else
{
    $packageTypes = array('Adventure', 'Cultural', 'Wildlife', 'Trekking');
    $pid = intval($_GET['pid']);
    // initialize messages
    $msg = '';
    $error = '';
    
    if(isset($_POST['submit']))
    {
        $pname = $_POST['packagename'];
        $ptype = $_POST['packagetype'];
        $plocation = $_POST['packagelocation'];
        $ppriceNpr = isset($_POST['packageprice']) ? floatval($_POST['packageprice']) : 0;
        $pprice = round(convert_npr_to_usd($ppriceNpr), 2);
        $pduration = isset($_POST['durationdays']) ? intval($_POST['durationdays']) : 1;
        $pmaxpeople = isset($_POST['maxpeople']) ? intval($_POST['maxpeople']) : 0;
        $pfeatures = $_POST['packagefeatures'];
        $pdetails = $_POST['packagedetails'];
        $pvideo = isset($_POST['videourl']) ? trim($_POST['videourl']) : '';
        
        if(!in_array($ptype, $packageTypes, true)) {
            $error = "Please select a valid package type.";
        } elseif($pduration < 1) {
            $error = "Duration must be at least 1 day.";
        } elseif($pmaxpeople < 1) {
            $error = "People limit must be at least 1.";
        } elseif($ppriceNpr <= 0) {
            $error = "Price must be greater than 0 NPR.";
        } else {
            $sql = "UPDATE tbltourpackages SET PackageName=:pname, PackageType=:ptype, 
                    PackageLocation=:plocation, PackagePrice=:pprice, DurationDays=:pduration, MaxPeople=:pmaxpeople, PackageFetures=:pfeatures, 
                    PackageDetails=:pdetails, VideoUrl=:pvideo WHERE PackageId=:pid";
            
            $query = $dbh->prepare($sql);
            $query->bindParam(':pname', $pname, PDO::PARAM_STR);
            $query->bindParam(':ptype', $ptype, PDO::PARAM_STR);
            $query->bindParam(':plocation', $plocation, PDO::PARAM_STR);
            $query->bindParam(':pprice', $pprice, PDO::PARAM_STR);
            $query->bindParam(':pduration', $pduration, PDO::PARAM_INT);
            $query->bindParam(':pmaxpeople', $pmaxpeople, PDO::PARAM_INT);
            $query->bindParam(':pfeatures', $pfeatures, PDO::PARAM_STR);
            $query->bindParam(':pdetails', $pdetails, PDO::PARAM_STR);
            $query->bindParam(':pvideo', $pvideo, PDO::PARAM_STR);
            $query->bindParam(':pid', $pid, PDO::PARAM_INT);
            $query->execute();
            
            $msg = "Package updated successfully!";
        }
    }
    
    // Fetch package details
    $sql = "SELECT * FROM tbltourpackages WHERE PackageId=:pid";
    $query = $dbh->prepare($sql);
    $query->bindParam(':pid', $pid, PDO::PARAM_INT);
    $query->execute();
    $result = $query->fetch(PDO::FETCH_OBJ);
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Package - Yatra Admin</title>
<link href="css/style.css" rel="stylesheet" type="text/css" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<div class="form-container" style="max-width: 800px; margin: 40px auto; padding: 40px;">
    <div style="text-align: center; margin-bottom: 30px;">
        <i class="fas fa-edit" style="font-size: 56px; background: linear-gradient(135deg, #3b82f6, #8b5cf6); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 16px;"></i>
        <h2><i class="fas fa-box"></i> Edit Tour Package</h2>
        <p style="color: #64748b; margin-top: 8px;">Update package information</p>
    </div>
    
    <?php if($msg) { echo "<div class='success-msg'><i class='fas fa-check-circle'></i> $msg</div>"; } ?>
    <?php if($error) { echo "<div class='error-msg'><i class='fas fa-exclamation-triangle'></i> $error</div>"; } ?>
    
    <form method="post">
        <div class="row">
            <div class="col-md-6 mb-4">
                <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-tag"></i> Package Name:</label>
                <input type="text" name="packagename" class="form-control" value="<?php echo htmlentities($result->PackageName); ?>" required>
            </div>
            
            <div class="col-md-6 mb-4">
                <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-list"></i> Package Type:</label>
                <?php $selectedType = isset($_POST['packagetype']) ? $_POST['packagetype'] : $result->PackageType; ?>
                <select name="packagetype" class="form-control" required>
                    <option value="">Select package type</option>
                    <?php foreach($packageTypes as $type) { ?>
                        <option value="<?php echo htmlentities($type); ?>" <?php echo ($selectedType === $type) ? 'selected' : ''; ?>>
                            <?php echo htmlentities($type); ?>
                        </option>
                    <?php } ?>
                    <?php if(!empty($selectedType) && !in_array($selectedType, $packageTypes, true)) { ?>
                        <option value="<?php echo htmlentities($selectedType); ?>" selected><?php echo htmlentities($selectedType); ?> (Current)</option>
                    <?php } ?>
                </select>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-4">
                <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-map-marker-alt"></i> Location:</label>
                <input type="text" name="packagelocation" class="form-control" value="<?php echo htmlentities($result->PackageLocation); ?>" required>
            </div>
            
            <div class="col-md-6 mb-4">
                <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-money-bill-wave"></i> Price (NPR):</label>
                <input type="number" name="packageprice" class="form-control" min="0" step="0.01" value="<?php echo isset($_POST['packageprice']) ? htmlentities($_POST['packageprice']) : htmlentities(number_format(convert_usd_to_npr($result->PackagePrice), 2, '.', '')); ?>" required>
                <small id="usdPreview" style="color: #64748b; display: block; margin-top: 6px;">Stored value (USD): <?php echo '$' . number_format((float)$result->PackagePrice, 2); ?></small>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-clock"></i> Duration (days):</label>
            <input type="number" name="durationdays" class="form-control" min="1" step="1" value="<?php echo isset($_POST['durationdays']) ? intval($_POST['durationdays']) : max(1, intval($result->DurationDays)); ?>" required>
        </div>

        <div class="mb-4">
            <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-users"></i> People Limit:</label>
            <input type="number" name="maxpeople" class="form-control" min="1" step="1" value="<?php echo isset($_POST['maxpeople']) ? intval($_POST['maxpeople']) : intval($result->MaxPeople); ?>" required>
            <small style="color: #64748b; display: block; margin-top: 6px;">Maximum number of people allowed for this trip date</small>
        </div>
        
        <div class="mb-4">
            <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-star"></i> Package Features:</label>
            <textarea name="packagefeatures" class="form-control" rows="4" required><?php echo htmlentities($result->PackageFetures); ?></textarea>
            <small style="color: #64748b; display: block; margin-top: 6px;">Separate features with commas or new lines</small>
        </div>
        
        <div class="mb-4">
            <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-info-circle"></i> Package Details:</label>
            <textarea name="packagedetails" class="form-control" rows="6" required><?php echo htmlentities($result->PackageDetails); ?></textarea>
            <small style="color: #64748b; display: block; margin-top: 6px;">Provide detailed description of the package</small>
        </div>

        <div class="mb-4">
            <label class="form-label" style="font-weight: 600; color: #0f172a;"><i class="fas fa-video"></i> Video URL (optional):</label>
            <input type="url" name="videourl" class="form-control" value="<?php echo isset($_POST['videourl']) ? htmlentities($_POST['videourl']) : htmlentities($result->VideoUrl); ?>" placeholder="https://www.youtube.com/watch?v=...">
        </div>
        
        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" name="submit" class="btn btn-primary" style="flex: 1;"><i class="fas fa-save"></i> Update Package</button>
            <a href="manage-packages.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
        </div>
    </form>
</div>

<script>
window.addEventListener('load', function() {
    document.body.style.opacity = '0';
    setTimeout(() => {
        document.body.style.transition = 'opacity 0.5s ease';
        document.body.style.opacity = '1';
    }, 100);
});

document.querySelectorAll('.form-group').forEach((group, index) => {
    group.style.animation = `fadeInUp 0.6s ease-out ${index * 0.1}s both`;
});

document.querySelectorAll('.btn').forEach(button => {
    button.addEventListener('click', function(e) {
        this.style.animation = 'pulse 0.5s ease';
        setTimeout(() => this.style.animation = '', 500);
    });
});

(function(){
    const input = document.querySelector('input[name="packageprice"]');
    const preview = document.getElementById('usdPreview');
    const rate = <?php echo json_encode((float)(defined('USD_TO_NPR_RATE') ? USD_TO_NPR_RATE : 130.00)); ?>;
    function updatePreview() {
        if (!input || !preview) return;
        const npr = parseFloat(input.value || '0');
        if (!npr || npr <= 0 || rate <= 0) {
            preview.textContent = 'Stored value (USD): --';
            return;
        }
        const usd = npr / rate;
        preview.textContent = 'Stored value (USD): $' + usd.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    if (input) {
        input.addEventListener('input', updatePreview);
        updatePreview();
    }
})();
</script>

</body>
</html>
<?php 
}
?>
