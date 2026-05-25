<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventori - Restorasi Helm Casa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 font-sans text-slate-800">

    <!-- NAVBAR ATAS (Seperti Screenshot Asli) -->
    <nav class="bg-[#111827] text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center text-xl font-bold text-amber-500 tracking-wider">
                    <i class="fas fa-sliders-h mr-2"></i> CASAHELMET
                </div>
                
                <!-- Menu Kanan -->
                <div class="flex items-center space-x-6">
                    <span class="text-xs text-amber-400 border border-amber-400 px-2 py-1 rounded hidden md:inline-block">
                        Metode: Mix/Average (PHP)
                    </span>
                    
                    <?php if(isset($_SESSION['nama_lengkap'])): ?>
                    <div class="flex items-center space-x-4 ml-4 border-l border-slate-700 pl-4">
                        <span class="text-sm text-gray-300">Halo, <span class="text-amber-500 font-semibold"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span></span>
                        <a href="logout.php" class="bg-red-600 hover:bg-red-700 text-white px-4 py-1.5 rounded text-sm font-medium transition-colors">
                            Logout
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- KONTEN UTAMA -->
    <div class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">