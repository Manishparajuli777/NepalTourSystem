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

    // initialize status messages to avoid undefined variable warnings
    $msg = '';
    $error = '';

    if(isset($_POST['submit']))
    {
        // verify CSRF
        if (empty($_POST['_csrf']) || !verify_csrf_token($_POST['_csrf'])) {
            $error = "Invalid form submission.";
        } else {
            $pname = trim($_POST['packagename']);
            $ptype = trim($_POST['packagetype']);
            $plocation = trim($_POST['packagelocation']);
            $ppriceNpr = isset($_POST['packageprice']) ? floatval($_POST['packageprice']) : 0;
            $pprice = round(convert_npr_to_usd($ppriceNpr), 2);
            $pduration = isset($_POST['durationdays']) ? intval($_POST['durationdays']) : 1;
            $pmaxpeople = isset($_POST['maxpeople']) ? intval($_POST['maxpeople']) : 0;
            $pfeatures = trim($_POST['packagefeatures']);
            $pdetails = trim($_POST['packagedetails']);
            $pvideo = isset($_POST['videourl']) ? trim($_POST['videourl']) : '';

            // Validate package type
            if(!in_array($ptype, $packageTypes, true)) {
                $error = "Please select a valid package type.";
            }

            if (empty($error) && $pmaxpeople < 1) {
                $error = "People limit must be at least 1.";
            }

            if (empty($error) && $pduration < 1) {
                $error = "Duration must be at least 1 day.";
            }

            if (empty($error) && $ppriceNpr <= 0) {
                $error = "Price must be greater than 0 NPR.";
            }

            // Validate and store uploaded image
            if (empty($error) && isset($_FILES['packageimage']) && $_FILES['packageimage']['error'] === UPLOAD_ERR_OK) {
                $allowedExt = ['jpg','jpeg','png','gif'];
                $maxSize = 2 * 1024 * 1024; // 2 MB
                $tmpName = $_FILES['packageimage']['tmp_name'];
                $origName = $_FILES['packageimage']['name'];
                $filesize = $_FILES['packageimage']['size'];

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmpName);
                finfo_close($finfo);

                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if ($filesize > $maxSize) {
                    $error = "Image file is too large (max 2 MB).";
                } elseif (!in_array($ext, $allowedExt, true)) {
                    $error = "Invalid image file type.";
                } elseif (!in_array($mime, ['image/jpeg','image/png','image/gif'], true)) {
                    $error = "Invalid image file type (mime).";
                } else {
                    // create a safe, unique filename
                    $safeName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                    $dest = __DIR__ . '/../photo/' . $safeName;
                    if (!move_uploaded_file($tmpName, $dest)) {
                        $error = "Failed to save uploaded image.";
                    } else {
                        $pimage = $safeName;
                    }
                }
            } else {
                $error = $error ?: "Please provide a package image.";
            }

            // If no error, insert package
            if (empty($error)) {
                $sql = "INSERT INTO tbltourpackages(PackageName, PackageType, PackageLocation, PackagePrice, DurationDays, MaxPeople, PackageFetures, PackageDetails, PackageImage, VideoUrl) 
                    VALUES(:pname, :ptype, :plocation, :pprice, :pduration, :pmaxpeople, :pfeatures, :pdetails, :pimage, :pvideo)";
                
                $query = $dbh->prepare($sql);
                $query->bindParam(':pname', $pname, PDO::PARAM_STR);
                $query->bindParam(':ptype', $ptype, PDO::PARAM_STR);
                $query->bindParam(':plocation', $plocation, PDO::PARAM_STR);
                $query->bindParam(':pprice', $pprice, PDO::PARAM_STR);
                $query->bindParam(':pduration', $pduration, PDO::PARAM_INT);
                $query->bindParam(':pmaxpeople', $pmaxpeople, PDO::PARAM_INT);
                $query->bindParam(':pfeatures', $pfeatures, PDO::PARAM_STR);
                $query->bindParam(':pdetails', $pdetails, PDO::PARAM_STR);
                $query->bindParam(':pimage', $pimage, PDO::PARAM_STR);
                $query->bindParam(':pvideo', $pvideo, PDO::PARAM_STR);
                
                $query->execute();
                $msg = "Package Created Successfully!";
            }
        }
    }
?>
<!DOCTYPE HTML>
<html>
<head>
<title>Nepal Tourism | Create Package</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<link href="css/style.css" rel="stylesheet" type="text/css" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body {
    background: #f4f4f4;
    padding: 20px;
}
.form-container {
    background: white;
    padding: 30px;
    border-radius: 8px;
    max-width: 800px;
    margin: auto;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
.success-msg {
    background: #d4edda;
    color: #155724;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}
.error-msg {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}
</style>
</head>
<body>
<div class="form-container">
    <h2>Create New Tour Package</h2>
    <?php if($msg) { echo "<div class='success-msg'>$msg</div>"; } ?>
    <?php if($error) { echo "<div class='error-msg'>$error</div>"; } ?>
    
    <form method="post" enctype="multipart/form-data">
        <?php echo csrf_input(); ?>
        <div class="form-group">
            <label>Package Name:</label>
            <input type="text" name="packagename" class="form-control" placeholder="e.g., Kathmandu Valley Tour" required>
        </div>
        
        <div class="form-group">
            <label>Package Type:</label>
            <select name="packagetype" class="form-control" required>
                <option value="">Select package type</option>
                <?php foreach($packageTypes as $type) { ?>
                    <option value="<?php echo htmlentities($type); ?>" <?php echo (isset($_POST['packagetype']) && $_POST['packagetype'] === $type) ? 'selected' : ''; ?>>
                        <?php echo htmlentities($type); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Location:</label>
            <input type="text" name="packagelocation" class="form-control" placeholder="e.g., Kathmandu, Pokhara, Everest" required>
        </div>
        
        <div class="form-group">
            <label>Price (NPR):</label>
            <input type="number" name="packageprice" class="form-control" step="0.01" min="0" placeholder="e.g., 25000" value="<?php echo isset($_POST['packageprice']) ? htmlentities($_POST['packageprice']) : ''; ?>" required>
            <small id="usdPreview" style="color:#64748b;display:block;margin-top:6px;">Stored value (USD): --</small>
        </div>

        <div class="form-group">
            <label>Duration (Days):</label>
            <input type="number" name="durationdays" class="form-control" min="1" step="1" value="<?php echo isset($_POST['durationdays']) ? intval($_POST['durationdays']) : 1; ?>" required>
        </div>

        <div class="form-group">
            <label>People Limit:</label>
            <input type="number" name="maxpeople" class="form-control" min="1" step="1" value="<?php echo isset($_POST['maxpeople']) ? intval($_POST['maxpeople']) : 20; ?>" required>
        </div>
        
        <div class="form-group">
            <label>Features:</label>
            <input type="text" name="packagefeatures" class="form-control" placeholder="e.g., Free hotel pickup, Guided tours, Meals included" required>
        </div>
        
        <div class="form-group">
            <label>Description:</label>
            <textarea name="packagedetails" class="form-control" rows="5" placeholder="Detailed package description" required></textarea>
        </div>
        
        <div class="form-group">
            <label>Package Image:</label>
            <input type="file" name="packageimage" class="form-control" required>
        </div>

        <div class="form-group">
            <label>Video URL (optional):</label>
            <input type="url" name="videourl" class="form-control" placeholder="https://www.youtube.com/watch?v=..." value="<?php echo isset($_POST['videourl']) ? htmlentities($_POST['videourl']) : ''; ?>">
        </div>
        
        <button type="submit" name="submit" class="btn btn-primary">Create Package</button>
        <a href="dashboard.php" class="btn btn-secondary">Back</a>
    </form>
</div>
<script>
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
