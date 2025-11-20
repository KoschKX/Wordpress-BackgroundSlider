jQuery(document).ready(function($){
    var $container = $('#bg-slider-container');
    var $images = $container.find('.bg-slider-image');
    var current = 0;
    
    var duration = $container.data('duration') ? parseInt($container.data('duration')) : 4000;
    var fadeStart = $container.data('fade-start') !== undefined ? parseInt($container.data('fade-start')) : 0;
    var fadeEnd = $container.data('fade') !== undefined ? parseInt($container.data('fade')) : 60;
    var crossfadeDuration = $container.data('crossfade-duration') ? parseInt($container.data('crossfade-duration')) : 1000;
    var crossfadeType = $container.data('crossfade-type') ? $container.data('crossfade-type') : 'linear';
    
    // gradient mask from solid to transparent
    var maskCSS = 'linear-gradient(to bottom, rgba(0,0,0,1) 0%, rgba(0,0,0,1) ' + fadeStart + '%, rgba(0,0,0,0) ' + fadeEnd + '%, rgba(0,0,0,0) 100%)';
    $container.css({'--bg-slider-mask': maskCSS});
    
    function crossfadeImage(nextIdx) {
        if($images.length==1) return;
        
        var $currentImg = $images.eq(current);
        var $nextImg = $images.eq(nextIdx);
        
        $nextImg.css({
            opacity: 0,
            display: 'block',
            'z-index': 2,
            transition: 'opacity ' + crossfadeDuration + 'ms ' + crossfadeType
        });
        
        $currentImg.css({
            'z-index': 1,
            transition: 'opacity ' + crossfadeDuration + 'ms ' + crossfadeType
        });
        
        // force reflow
        $nextImg[0].offsetHeight;
        $currentImg[0].offsetHeight;
        
        // crossfade
        $nextImg.css({opacity: 1});
        $currentImg.css({opacity: 0});
        
        // cleanup after transition
        setTimeout(function() {
            $currentImg.css({display: 'none', 'z-index': '', transition: ''});
            $nextImg.css({'z-index': '', opacity: 1, transition: ''});
            current = nextIdx;
        }, crossfadeDuration);
    }
    
    function showImage(idx) {
        $images.css({opacity: 0, display: 'none', 'z-index': ''}).removeClass('active');
        $images.eq(idx).css({opacity: 1, display: 'block'}).addClass('active');
    }
    
    function nextImage() {
        if($images.length==1) return;
        var nextIdx = (current + 1) % $images.length;
        crossfadeImage(nextIdx);
    }
    
    if ($images.length > 0) {
        document.querySelector('body').classList.add('has_slider');
        showImage(current);
        setInterval(nextImage, duration);
    }
});