<?php
// This file is included in various pages to provide a consistent navigation bar.
// It typically includes a search bar, user profile information, and potentially notification/settings links.

// Ensure $admin (and $_SESSION['admin_name']) is available if used within the navbar.
// In pages like dashboard.php, admin information is fetched before including navbar.php.

?>
<nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
  <div class="container-fluid py-1 px-3">
    <nav aria-label="breadcrumb">
      <!-- The page title will be dynamically set by each individual page -->
      <h6 class="font-weight-bolder mb-0">Dashboard</h6> <!-- Default title, will be overridden by JS/PHP in specific pages -->
    </nav>
    <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
      <div class="ms-md-auto pe-md-3 d-flex align-items-center">
        <div class="input-group">
          <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
          <input type="text" class="form-control" placeholder="Type here...">
        </div>
      </div>
      <ul class="navbar-nav justify-content-end">
        <li class="nav-item d-flex align-items-center">
          <a href="javascript:;" class="nav-link text-body font-weight-bold px-0">
            <i class="fa fa-user me-sm-1"></i>
            <span class="d-sm-inline d-none"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
          </a>
        </li>
        <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
          <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav">
            <div class="sidenav-toggler-inner">
              <i class="sidenav-toggler-line"></i>
              <i class="sidenav-toggler-line"></i>
              <i class="sidenav-toggler-line"></i>
            </div>
          </a>
        </li>
        <li class="nav-item px-3 d-flex align-items-center">
          <a href="javascript:;" class="nav-link text-body p-0">
            <i class="fa fa-cog fixed-plugin-button-share" aria-hidden="true"></i>
          </a>
        </li>
        <li class="nav-item dropdown pe-2 d-flex align-items-center">
          <a href="javascript:;" class="nav-link text-body p-0" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-bell cursor-pointer"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end px-2 py-3 me-sm-n4" aria-labelledby="dropdownMenuButton">
            <li class="mb-2">
              <a class="dropdown-item border-radius-md" href="javascript:;">
                <div class="d-flex py-1">
                  <div class="my-auto">
                    <img src="../assets/img/small-logos/logo-spotify.svg" class="avatar avatar-sm bg-gradient-dark me-3" alt="logo spotify">
                  </div>
                  <div class="d-flex flex-column justify-content-center">
                    <h6 class="text-sm font-weight-normal mb-1">
                      <span class="font-weight-bold">New album</span> by Travis Scott
                    </h6>
                    <p class="text-xs text-secondary mb-0">
                      <i class="fa fa-clock me-1"></i>
                      13 minutes ago
                    </p>
                  </div>
                </div>
              </a>
            </li>
            <li class="mb-2">
              <a class="dropdown-item border-radius-md" href="javascript:;">
                <div class="d-flex py-1">
                  <div class="avatar avatar-sm bg-gradient-secondary me-3 my-auto">
                    <svg width="12px" height="12px" viewBox="0 0 43 36" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
                      <title>credit-card</title>
                      <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                        <g transform="translate(-2169.000000, -745.000000)" fill="#FFFFFF" fill-rule="nonzero">
                          <g transform="translate(1716.000000, 291.000000)">
                            <g transform="translate(453.000000, 454.000000)">
                              <path class="color-background" d="M43.0933333,0.086851084 L42.8666667,0 L42.8666667,35.8333333 L43.0933333,35.8333333 C43.2841667,35.8333333 43.475,35.7601667 43.6225,35.6133333 C43.77,35.4666667 43.8433333,35.2758333 43.8433333,35.0841667 L43.8433333,0.833333333 C43.8433333,0.641666667 43.77,0.450833333 43.6225,0.304166667 C43.475,0.1575 43.2841667,0.086851084 43.0933333,0.086851084 Z" opacity="0.593633743"></path>
                              <path class="color-background" d="M15.23,35.1333333 L15.23,32.4166667 C15.23,31.4586667 15.6523333,30.499 16.408,29.805 L17.587,28.73 C18.2065,28.1695 18.2065,27.221 17.587,26.66 L16.408,25.585 C15.6523333,24.891 15.23,23.9323333 15.23,22.9743333 L15.23,19.23 C15.23,18.272 15.6523333,17.3123333 16.408,16.618 L17.587,15.543 C18.2065,14.9825 18.2065,14.034 17.587,13.4735 L16.408,12.398 C15.6523333,11.704 15.23,10.7453333 15.23,9.78733333 L15.23,7.06666667 C15.23,6.10866667 15.6523333,5.149 16.408,4.455 L17.587,3.38 C18.2065,2.8195 18.2065,1.871 17.587,1.3105 L16.408,0.2355 C15.6523333,-0.4585 15.23,-1.41716667 15.23,-2.37516667 L15.23,0.086851084 Z" transform="translate(29.185000, 18.000000) rotate(-45.000000) translate(-29.185000, -18.000000) "
></path>
                            </g>
                          </g>
                        </g>
                      </g>
                    </svg>
                  </div>
                  <div class="d-flex flex-column justify-content-center">
                    <h6 class="text-sm font-weight-normal mb-1">
                      Payment successfully completed
                    </h6>
                    <p class="text-xs text-secondary mb-0">
                      <i class="fa fa-clock me-1"></i>
                      2 days
                    </p>
                  </div>
                </div>
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav> 