<?php

/**
 * Layout quản trị dùng chung.
 *
 * @var \App\View\AppView $this
 */

use Cake\Core\Configure;

$appName = (string)Configure::read('App.name', 'Human Resource Management');
$pageTitle = $this->fetch('title');
$logo = (string)Configure::read('App.logo', 'hrm-logo.svg');
?>
<!DOCTYPE html>
<html lang="<?= h(str_replace('_', '-', (string)Configure::read('App.defaultLocale', 'vi_VN'))) ?>">

<head>
    <?= $this->Html->charset() ?>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= h($pageTitle === '' ? $appName : $pageTitle . ' | ' . $appName) ?>
    </title>

    <?= $this->Html->meta('icon', Configure::read('App.favicon', '/img/hrm-favicon.svg')) ?>

    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>

    <link href="https://fonts.googleapis.com/css?family=Open+Sans:400,600,800" rel="stylesheet">

    <!-- =====================================================
         CSS THEME
    ====================================================== -->

    <!-- Bootstrap -->
    <?= $this->Html->css('/assets/admin/css/bootstrap.min.css') ?>

    <!-- Icons -->
    <?= $this->Html->css('/assets/admin/icon/feather/css/feather.css') ?>
    <?= $this->Html->css('/assets/admin/icon/icofont/css/icofont.css') ?>
    <?= $this->Html->css('/assets/admin/icon/themify-icons/themify-icons.css') ?>

    <!-- Plugins -->
    <?= $this->Html->css('/assets/admin/css/prism.css') ?>

    <!-- Main Theme CSS -->
    <?= $this->Html->css('/assets/admin/css/style.css') ?>
    <?= $this->Html->css('/assets/admin/css/jquery.mCustomScrollbar.css') ?>

    <?= $this->Html->css('/assets/jqwidgets/style/jqx.base.css'); ?>
    <?= $this->Html->css('/assets/jqwidgets/style/jqx.metro.css'); ?>

    <?= $this->Html->css('pnotify/pnotify.css') ?>
    <?= $this->Html->css('pnotify/pnotify.buttons.css') ?>

    <?= $this->Html->css('common/site.custom') ?>
    <?= $this->Html->css('common/site.controls') ?>
    <?= $this->Html->css('common/http-progress') ?>

    <!-- CSS riêng của từng trang -->
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>

</head>

<body>
    <div id="http-progress" aria-hidden="true"></div>
    <!-- Pre-loader start -->
    <div class="theme-loader">
        <div class="ball-scale">
            <div class='contain'>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
                <div class="ring">
                    <div class="frame"></div>
                </div>
            </div>
        </div>
    </div>
    <!-- Pre-loader end -->

    <!-- Menu header start -->
    <div id="pcoded" class="pcoded">
        <div class="pcoded-overlay-box"></div>
        <div class="pcoded-container navbar-wrapper">
            <nav class="navbar header-navbar pcoded-header">
                <div class="navbar-wrapper">

                    <div class="navbar-logo">
                        <a class="mobile-menu" id="mobile-collapse" href="#!">
                            <i class="feather icon-menu"></i>
                        </a>
                        <a class="app-brand" href="<?= h($this->Url->build(['_name' => 'dashboard'])) ?>">
                            <?php if ($logo !== ''): ?>
                                <?= $this->Html->image($logo, ['class' => 'app-brand-logo', 'alt' => '']) ?>
                            <?php endif; ?>
                            <span><?= h(Configure::read('App.shortName', 'HRM')) ?></span>
                        </a>
                        <a class="mobile-options">
                            <i class="feather icon-more-horizontal"></i>
                        </a>
                    </div>

                    <div class="navbar-container">
                        <ul class="nav-left">
                            <li class="header-search">
                                <div class="main-search morphsearch-search">
                                    <div class="input-group">
                                        <span class="input-group-prepend search-close">
                                            <i class="feather icon-x input-group-text"></i>
                                        </span>
                                        <input type="text" class="form-control" placeholder="Enter Keyword">
                                        <span class="input-group-append search-btn">
                                            <i class="feather icon-search input-group-text"></i>
                                        </span>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <a href="#!" onclick="javascript:toggleFullScreen()" class="waves-effect waves-light">
                                    <i class="full-screen feather icon-maximize"></i>
                                </a>
                            </li>
                        </ul>
                        <?= $this->cell('HeaderAccount')->render() ?>
                    </div>
                </div>
            </nav>

            <div class="pcoded-main-container">
                <div class="pcoded-wrapper">
                    <!-- Sidebar động -->
                    <?= $this->element('admin/sidebar') ?>
                    <div class="pcoded-content">
                        <div class="pcoded-inner-content">
                            <!-- Main-body start -->
                            <div class="main-body">
                                <div class="page-wrapper">
                                    <?php if (!$this->fetch('useCrudPageHeader')) : ?>
                                    <!-- Page-header start -->
                                    <div class="page-header">
                                        <div class="row align-items-end">
                                            <div class="col-lg-6">
                                                <div class="page-header-title">
                                                    <div class="d-inline">
                                                        <h6><?= h($pageTitle ?? '') ?></h6>
                                                        <?php if (!empty($pageDescription)): ?>
                                                            <span><?= h($pageDescription) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-lg-6">
                                                <div class="page-header-breadcrumb">
                                                    <ul class="breadcrumb-title">
                                                        <li class="breadcrumb-item" style="float: left;">
                                                            <a href="<?= h($this->Url->build(['_name' => 'dashboard'])) ?>">
                                                                <i class="feather icon-home"></i>
                                                            </a>
                                                        </li>

                                                        <?php foreach (($breadcrumbs ?? []) as $breadcrumb): ?>
                                                            <li class="breadcrumb-item" style="float: left;">
                                                                <?php if (!empty($breadcrumb['url'])): ?>
                                                                    <a href="<?= $this->Url->build($breadcrumb['url']) ?>">
                                                                        <?= h($breadcrumb['title']) ?>
                                                                    </a>
                                                                <?php else: ?>
                                                                    <?= h($breadcrumb['title']) ?>
                                                                <?php endif; ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Page-header end -->
                                    <?php endif; ?>

                                    <!-- Page body start -->
                                    <div class="page-body">

                                        <!-- Thông báo -->
                                        <?= $this->Flash->render() ?>

                                        <!-- Nội dung từng màn hình -->
                                        <?= $this->fetch('content') ?>

                                    </div>
                                    <!-- Page body end -->

                                </div>
                            </div>
                            <!-- Main-body end -->

                            <div id="styleSelector">

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- =====================================================
         JAVASCRIPT THEME
    ====================================================== -->

    <!-- jQuery -->
    <?= $this->Html->script('/assets/admin/js/jquery-3.7.1.min.js') ?>

    <!-- jQuery UI -->
    <?= $this->Html->script('/assets/admin/js/jquery-ui-1.14.2.min.js') ?>

    <!-- Popper -->
    <?= $this->Html->script('/assets/admin/js/popper.min.js') ?>

    <!-- Bootstrap -->
    <?= $this->Html->script('/assets/admin/js/bootstrap.min.js') ?>

    <!-- Modernizr -->
    <?= $this->Html->script('/assets/admin/js/modernizr.js') ?>

    <!-- Scrollbar plugins -->
    <?= $this->Html->script('/assets/admin/js/jquery.slimscroll.js') ?>
    <?= $this->Html->script('/assets/admin/js/jquery.mCustomScrollbar.concat.min.js') ?>

    <!-- Theme scripts -->
    <?= $this->Html->script('/assets/admin/js/pcoded.min.js') ?>
    <?= $this->Html->script('/assets/admin/js/menu-sidebar-fixed.js') ?>
    <?= $this->Html->script('/assets/admin/js/script.js') ?>

    <?= $this->Html->script([
        '/assets/jqwidgets/js/jqxcore.js',
        '/assets/jqwidgets/js/jqxdata.js',
        '/assets/jqwidgets/js/jqxbuttons.js',
        '/assets/jqwidgets/js/jqxscrollbar.js',
        '/assets/jqwidgets/js/jqxlistbox.js',
        '/assets/jqwidgets/js/jqxdropdownlist.js',
        '/assets/jqwidgets/js/jqxmenu.js',

        '/assets/jqwidgets/js/jqxgrid.js',
        '/assets/jqwidgets/js/jqxgrid.pager.js',
        '/assets/jqwidgets/js/jqxgrid.selection.js',
        '/assets/jqwidgets/js/jqxgrid.sort.js',
        '/assets/jqwidgets/js/jqxgrid.filter.js',
        '/assets/jqwidgets/js/jqxgrid.columnsresize.js',
        '/assets/jqwidgets/js/jqxgrid.grouping.js',
        '/assets/jqwidgets/js/jqxgrid.aggregates.js',

        '/assets/jqwidgets/js/jqxdropdownbutton',
        '/assets/jqwidgets/js/jqxtree',
        
        '/assets/jqwidgets/js/jqxdatetimeinput',
        '/assets/jqwidgets/js/jqxcalendar',
        '/assets/jqwidgets/js/jqxtooltip',
        '/assets/jqwidgets/js/jqxcheckbox',
    ]); ?>

    <!-- =====================================================
     MOMENT & AXIOS
    ====================================================== -->
    <?= $this->Html->script('/assets/moment/moment.js') ?>
    <?= $this->Html->script('/assets/axios/axios.min.js') ?>
    <?= $this->Html->script('/assets/sweetalert2/sweetalert2.js') ?>

    <!-- =====================================================
     COMMON JAVASCRIPT
    ====================================================== -->
    <?= $this->Html->script('/js/common/http-progress.js') ?>
    <?= $this->Html->script('/js/common/axios-config.js') ?>
    <?= $this->Html->script('/js/common/jqx-common.js') ?>
    <?= $this->Html->script('/js/common/form.js') ?>
    <?= $this->Html->script('/js/common/grid-layout.js') ?>
    <?= $this->Html->script('/js/common/grid-common.js') ?>
    <?= $this->Html->script('/js/common/crud.js') ?>

    <?= $this->Html->script([
        'pnotify/pnotify.js',
        'pnotify/pnotify.desktop.js',
        'pnotify/pnotify.buttons.js',
        'pnotify/pnotify.confirm.js',
        'pnotify/pnotify.callbacks.js',
        'pnotify/pnotify.animate.js',
        'pnotify/pnotify.history.js',
        'pnotify/pnotify.mobile.js',
        'pnotify/pnotify.nonblock.js',
        'common/notify-common.js'
    ]) ?>

    <!-- =====================================================
     JAVASCRIPT RIÊNG TỪNG MÀN HÌNH
    ====================================================== -->
    <?= $this->fetch('script') ?>

</body>

</html>
