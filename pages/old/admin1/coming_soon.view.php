<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Coming Soon | Asset Transport</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        .coming-soon-img {
            width: 100%;
            max-width: 500px;
            min-width: 280px;
            border-radius: 1.2rem;
            object-fit: contain;
            margin-left: 2.5rem;
        }

        .coming-soon-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #222;
            margin-bottom: 0.5rem;
            letter-spacing: 1px;
        }

        .coming-soon-subtitle {
            font-size: 1.35rem;
            color: #4e54c8;
            font-weight: 700;
            margin-bottom: 1.2rem;
        }

        .coming-soon-desc {
            color: #555;
            font-size: 1.1rem;
            margin-bottom: 2rem;
            max-width: 400px;
        }

        @media (max-width: 991px) {
            .coming-soon-title {
                font-size: 2rem;
            }

            .coming-soon-img {
                max-width: 90vw;
                margin-bottom: 1.5rem;
            }
        }

        @media (max-width: 600px) {
            .coming-soon-title {
                font-size: 1.3rem;
            }

            .coming-soon-subtitle {
                font-size: 1rem;
            }

            .coming-soon-desc {
                font-size: 0.98rem;
            }
        }
    </style>
</head>


<body>
    <div class="row justify-content-start" style="max-width: 900px; margin: auto;">
        <div class="col-lg-6 order-2 order-lg-1 d-flex flex-column justify-content-center pe-lg-5 mb-4 mb-lg-0">
            <div class="coming-soon-title mb-2">Oops!<br>Under construction</div>
            <div class="coming-soon-desc mb-4">
                This feature is under development.<br>
                Please check back later!
            </div>
            <a href="javascript:history.back()" class="btn btn-primary px-4">Go Back</a>
        </div>
        <div class="col-lg-6 order-1 order-lg-3 text-center">
            <img src="../media/asset-construction.png" alt="Coming Soon" class="coming-soon-img img-fluid ms-lg-4">
        </div>
    </div>
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>