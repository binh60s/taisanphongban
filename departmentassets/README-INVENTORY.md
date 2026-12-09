# Module kiểm kê – Department Assets

Bổ sung module kiểm kê cho plugin GLPI 10.0.x. Không thay thế danh sách tài sản và cấu hình cột hiện có.

## Data model

- inventories: đợt kiểm kê, trạng thái và mốc snapshot/khóa.
- inventory_sheets: phiếu theo Entity/phòng ban.
- inventory_assets: bản chụp bất biến của tài sản GLPI, gồm Entity tài sản, người sử dụng thực tế, vị trí, serial và JSON snapshot.
- inventory_relations: quan hệ máy tính – thiết bị ngoại vi lấy từ liên kết GLPI.
- inventory_results: kết quả kiểm tra vật lý cho từng tài sản.
- inventory_discoveries: tài sản phát hiện ngoài danh sách; chỉ ghi nhận, không tự tạo tài sản GLPI.
- inventory_documents: liên kết hồ sơ kiểm kê với Documents của GLPI.
- inventory_approvals: quyết định xác nhận phiếu/đợt.
- inventory_actions: công việc xử lý chênh lệch.
- inventory_logs: nhật ký thao tác.

## Cài đặt / cập nhật

1. Sao lưu database GLPI.
2. Cập nhật plugin vào thư mục plugins/departmentassets.
3. Vì plugin đang từ bản 1.0.0 lên 1.1.0, hãy vào Setup > Plugins, chọn Uninstall rồi Install lại. Hook uninstall mới chỉ giữ nguyên bảng dữ liệu; không xóa preferences hoặc hồ sơ kiểm kê. Không thao tác nếu chưa có bản sao lưu.
4. Mở Tools > Quản lý kiểm kê.
5. Tạo đợt ở phạm vi Entity phù hợp. Khi chốt snapshot toàn công ty, người thao tác phải chọn Root entity và có quyền truy cập đệ quy đến các phòng ban cần kiểm kê.
6. Kiểm tra số lượng và phạm vi phiếu trước khi triển khai kiểm kê thực tế.

## Nguyên tắc an toàn

- Snapshot không tự đồng bộ lại khi tài sản GLPI thay đổi.
- Không tự tạo tài sản GLPI khi phát hiện tài sản ngoài danh sách.
- Không thay đổi quyền Documents. Tệp vẫn được quản lý và kiểm tra theo quyền GLPI.
- Uninstall plugin không xóa các bảng kiểm kê để tránh mất hồ sơ lịch sử.
- Bản đầu tiên chỉ cho tài khoản có quyền GLPI config UPDATE tạo đợt, chốt snapshot và khóa kỳ. Danh sách đợt vẫn bị giới hạn theo Entity đang hoạt động. Phân quyền nghiệp vụ chi tiết theo nhân viên/trưởng phòng/IT/quản trị kiểm kê chưa được bật trong bản đầu tiên.
