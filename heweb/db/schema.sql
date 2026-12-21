-- 配电箱 / 电线用量看板 —— 数据库结构 + 示例数据
-- 库名：pd_board   编码：utf8mb4

CREATE DATABASE IF NOT EXISTS pd_board DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pd_board;

-- 箱体类型（一级箱 / 二级箱 / 开关箱），target_qty 为计划数量，用于看板进度环
CREATE TABLE IF NOT EXISTS box_types (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(20)  NOT NULL,
  color_from  VARCHAR(10)  NOT NULL DEFAULT '#38bdf8',
  color_to    VARCHAR(10)  NOT NULL DEFAULT '#818cf8',
  target_qty  INT          NOT NULL DEFAULT 0,
  sort_order  INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 每一台配电箱的台账
CREATE TABLE IF NOT EXISTS boxes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  code       VARCHAR(40) NOT NULL COMMENT '箱体编号',
  type_id    INT         NOT NULL,
  location   VARCHAR(80) NOT NULL DEFAULT '' COMMENT '安装位置',
  status     TINYINT     NOT NULL DEFAULT 0 COMMENT '0=待安装 1=已安装',
  remark     VARCHAR(255) NOT NULL DEFAULT '',
  updated_at DATETIME    NOT NULL,
  KEY idx_type (type_id),
  CONSTRAINT fk_box_type FOREIGN KEY (type_id) REFERENCES box_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 电线用量台账
CREATE TABLE IF NOT EXISTS cables (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  spec       VARCHAR(60)  NOT NULL COMMENT '规格型号',
  circuit    VARCHAR(60)  NOT NULL DEFAULT '' COMMENT '用途 / 回路',
  length_m   DECIMAL(10,1) NOT NULL DEFAULT 0 COMMENT '已用量（米）',
  location   VARCHAR(80)  NOT NULL DEFAULT '' COMMENT '使用部位',
  remark     VARCHAR(255) NOT NULL DEFAULT '',
  updated_at DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 看板通用设置（标题、副标题、电线计划总量等）
CREATE TABLE IF NOT EXISTS settings (
  skey  VARCHAR(40)  PRIMARY KEY,
  sval  VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 看板底部滚动的备注 / 提醒
CREATE TABLE IF NOT EXISTS notes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  content    VARCHAR(255) NOT NULL,
  created_at DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- 初始数据 ----------
INSERT INTO box_types (name, color_from, color_to, target_qty, sort_order) VALUES
  ('一级箱', '#ff9f0a', '#ff2d55', 3,  1),
  ('二级箱', '#22d3ee', '#3b82f6', 8,  2),
  ('开关箱', '#34d399', '#a3e635', 24, 3)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO boxes (code, type_id, location, status, remark, updated_at) VALUES
  ('1AP-01', 1, '配电房 1# 柜', 1, '630A 总进线，已送电', NOW()),
  ('1AP-02', 1, '配电房 2# 柜', 1, '备用回路待接', NOW()),
  ('2AP-01', 2, '1F 强电井', 1, '供 1F 商铺', NOW()),
  ('2AP-02', 2, '2F 强电井', 1, '', NOW()),
  ('2AP-03', 2, '3F 强电井', 0, '箱体已到货，等桥架', NOW()),
  ('2AP-04', 2, '4F 强电井', 0, '', NOW()),
  ('3AP-01', 2, '地下室 A 区', 1, '水泵房专用', NOW()),
  ('3AP-02', 2, '地下室 B 区', 1, '', NOW()),
  ('1AL-01', 3, '1F 东侧走道', 1, '', NOW()),
  ('1AL-02', 3, '1F 西侧走道', 1, '', NOW()),
  ('1AL-03', 3, '1F 中庭', 1, '', NOW()),
  ('2AL-01', 3, '2F 东侧走道', 1, '', NOW()),
  ('2AL-02', 3, '2F 西侧走道', 1, '', NOW()),
  ('2AL-03', 3, '2F 中庭', 0, '', NOW()),
  ('3AL-01', 3, '3F 东侧走道', 1, '', NOW()),
  ('3AL-02', 3, '3F 西侧走道', 0, '待电缆敷设', NOW()),
  ('3AL-03', 3, '3F 中庭', 0, '', NOW()),
  ('B1AL-01', 3, 'B1 车库北', 1, '', NOW()),
  ('B1AL-02', 3, 'B1 车库南', 1, '', NOW()),
  ('B1AL-03', 3, 'B1 风机房', 0, '', NOW());

INSERT INTO cables (spec, circuit, length_m, location, remark, updated_at) VALUES
  ('YJV-4×70+1×35', '总进线', 180.0, '配电房 → 1AP', '两路进线已敷设完成', NOW()),
  ('YJV-4×35+1×16', '楼层干线', 260.0, '1F~4F 强电井', '', NOW()),
  ('YJV-4×25+1×16', '二级箱进线', 320.0, '地下室 A/B 区', '', NOW()),
  ('YJV-3×6+2×4',  '开关箱支线', 480.0, '各层走道', '剩余约 120m 待穿管', NOW()),
  ('BV-4',          '插座回路', 900.0, '1F~3F', '', NOW()),
  ('BV-2.5',        '照明回路', 1200.0, '全楼', '按图施工', NOW());

INSERT INTO settings (skey, sval) VALUES
  ('title',        '配电箱 · 电线用量看板'),
  ('subtitle',     '1#楼 机电安装工程'),
  ('cable_target', '5000')
ON DUPLICATE KEY UPDATE sval = VALUES(sval);

INSERT INTO notes (content, created_at) VALUES
  ('1AP-01 已送电，注意验电后再作业', NOW()),
  ('3AP-02 电缆到货，明日安排敷设', NOW()),
  ('BV-2.5 用量偏紧，本周补料 500m', NOW());
