<!DOCTYPE html>
<html lang="en-US" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">


    <!-- ===============================================-->
    <!--    Document Title-->
    <!-- ===============================================-->
    <title>Secret Clear Aligner System</title>


    <!-- ===============================================-->
    <!--    Favicons-->
    <!-- ===============================================-->
    <script src="{{ asset('public/dashboard') }}/assets/js/config.js"></script>
    <script src="{{ asset('public/dashboard') }}/vendors/overlayscrollbars/OverlayScrollbars.min.js"></script>


    <!-- ===============================================-->
    <!--    Stylesheets-->
    <!-- ===============================================-->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link
        href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,600,700%7cPoppins:300,400,500,600,700,800,900&amp;display=swap"
        rel="stylesheet">
    <link href="{{ asset('public/dashboard') }}/vendors/overlayscrollbars/OverlayScrollbars.min.css" rel="stylesheet">
    <link href="{{ asset('public/dashboard') }}/assets/css/theme-rtl.min.css" rel="stylesheet" id="style-rtl">
    <link href="{{ asset('public/dashboard') }}/assets/css/theme.min.css" rel="stylesheet" id="style-default">
    <link href="{{ asset('public/dashboard') }}/assets/css/user-rtl.min.css" rel="stylesheet" id="user-style-rtl">
    <link href="{{ asset('public/dashboard') }}/assets/css/user.min.css" rel="stylesheet" id="user-style-default">
    <style>
        @media print {
            .noprint {
                display: none !important;
            }

            .printyes {
                display: block !important;
            }

            body {
                -webkit-print-color-adjust: exact !important;
            }
        }

        .printyes {
            display: none;
        }

        @page {
            margin: 0;
        }



        @media print {
            body {
                zoom: 100%;
            }
        }

        @media print {
            @page {
                size: A3;
            }
        }
    </style>
    <script>
        var isRTL = JSON.parse(localStorage.getItem('isRTL'));
        if (isRTL) {
            var linkDefault = document.getElementById('style-default');
            var userLinkDefault = document.getElementById('user-style-default');
            linkDefault.setAttribute('disabled', true);
            userLinkDefault.setAttribute('disabled', true);
            document.querySelector('html').setAttribute('dir', 'rtl');
        } else {
            var linkRTL = document.getElementById('style-rtl');
            var userLinkRTL = document.getElementById('user-style-rtl');
            linkRTL.setAttribute('disabled', true);
            userLinkRTL.setAttribute('disabled', true);
        }
    </script>
</head>


<body onload="window.print()" style="background-color: #fff !important;">

    <!-- ===============================================-->
    <!--    Main Content-->
    <!-- ===============================================-->
    <main class="main" id="top">
        <div class="container-fluid px-0" data-layout="container-fluid">
            <div class="content">
                @include('patients.partials.invoice')
                <footer class="footer">
                    <div class="row g-0 justify-content-between fs--1 mt-4 mb-3">
                        <div class="col-12 col-sm-auto text-center">
                            <p class="mb-0 text-600">Thank you for using Secret Clear Aligner System <span
                                    class="d-none d-sm-inline-block">| </span><br class="d-sm-none" />
                                {{ date('Y') }} &copy;</p>
                        </div>
                        <div class="col-12 col-sm-auto text-center">
                            <p class="mb-0 text-600">All rights reserved</p>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
    </main>
    <!-- ===============================================-->
    <!--    End of Main Content-->
    <!-- ===============================================-->



    <!-- ===============================================-->
    <!--    JavaScripts-->
    <!-- ===============================================-->
    <script src="{{ asset('public/dashboard') }}/vendors/popper/popper.min.js"></script>
    <script src="{{ asset('public/dashboard') }}/vendors/bootstrap/bootstrap.min.js"></script>
    <script src="{{ asset('public/dashboard') }}/vendors/anchorjs/anchor.min.js"></script>
    <script src="{{ asset('public/dashboard') }}/vendors/is/is.min.js"></script>
    <script src="{{ asset('public/dashboard') }}/vendors/fontawesome/all.min.js"></script>
    <script src="{{ asset('public/dashboard') }}/vendors/lodash/lodash.min.js"></script>
    <script src="https://polyfill.io/v3/polyfill.min.js?features=window.scroll"></script>
    <script src="{{ asset('public/dashboard') }}/vendors/list.js/list.min.js"></script>
    <script src="{{ asset('public/dashboard') }}/assets/js/theme.js"></script>

</body>

</html>
