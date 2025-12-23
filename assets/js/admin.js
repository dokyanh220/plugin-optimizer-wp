(function($){
  $(function(){
    console.log('OdoTech admin loaded (v0.2.1)');
    
    // WordPress Media Library cho image selection
    var mediaUploader;
    
    $(document).on('click', '.twc-select-image', function(e) {
      e.preventDefault();
      var button = $(this);
      var targetId = button.data('target');
      var storeMode = button.data('store') || 'url';
      var inputField = $('#' + targetId);
      var previewContainer = button.closest('.twc-image-editor').find('.twc-image-preview');
      var urlDisplay = $('#' + targetId + '_display');
      
      // Tạo mới media uploader
      mediaUploader = wp.media({
        title: 'Chọn ảnh',
        button: {
          text: 'Sử dụng ảnh này'
        },
        multiple: false,
        library: {
          type: 'image'
        }
      });
      
      // Khi chọn ảnh
      mediaUploader.on('select', function() {
        var attachment = mediaUploader.state().get('selection').first().toJSON();
        var imageUrl = attachment.url;
        var storedValue = (storeMode === 'id') ? attachment.id : imageUrl;
        
        // Cập nhật hidden input
        inputField.val(storedValue);
        
        // Cập nhật preview
        previewContainer.html('<img src="' + imageUrl + '" style="max-width:100%;max-height:400px;display:inline-block;border:2px solid #ddd;box-shadow:0 2px 8px rgba(0,0,0,0.1);">');
        
        // Cập nhật URL display
        if (urlDisplay.length) {
          urlDisplay.text(storedValue);
        }
      });
      
      mediaUploader.open();
    });
    
    // Xóa ảnh
    $(document).on('click', '.twc-remove-image', function(e) {
      e.preventDefault();
      var button = $(this);
      var targetId = button.data('target');
      var inputField = $('#' + targetId);
      var previewContainer = button.closest('.twc-image-editor').find('.twc-image-preview');
      var urlDisplay = $('#' + targetId + '_display');
      
      // Clear input
      inputField.val('');
      
      // Clear preview
      previewContainer.html('<p style="color:#999;font-size:16px;">📷 Chưa có ảnh</p>');
      
      // Clear URL display
      if (urlDisplay.length) {
        urlDisplay.text('');
      }
    });
  });
})(jQuery);