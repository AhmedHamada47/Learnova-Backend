```mermaid
graph TB
    %% Actors
    Student[Student]
    Instructor[Instructor]
    Moderator[Moderator]
    CentralAdmin[Central Admin]
    AISystem[AI System]
    ExternalSystem[External System]

    %% Authentication Use Cases
    subgraph AUTH [Authentication & User Management]
        UC001[UC001: User Login]
        UC002[UC002: User Registration]
        UC003[UC003: Email Verification]
        UC004[UC004: Phone Verification]
        UC005[UC005: Profile Management]
        UC006[UC006: Avatar Upload]
        UC007[UC007: Password Reset]
        UC008[UC008: User Logout]
    end

    %% Academic Structure Use Cases
    subgraph ACADEMIC [Academic Structure Management]
        UC101[UC101: Manage Education Categories]
        UC102[UC102: Manage Departments]
        UC103[UC103: Manage Education Levels]
        UC104[UC104: Manage Courses]
        UC105[UC105: Manage Course Ideas]
        UC106[UC106: Manage Semesters]
        UC107[UC107: Assign Teacher to Course]
        UC108[UC108: Manage Branches]
        UC109[UC109: Manage Classrooms]
    end

    %% Content Management Use Cases
    subgraph CONTENT [Course Content Management]
        UC201[UC201: Upload Course Materials]
        UC202[UC202: Manage YouTube Videos]
        UC203[UC203: Manage PDF Documents]
        UC204[UC204: Manage Audio Files]
        UC205[UC205: Manage Text Content]
        UC206[UC206: Manage Images]
        UC207[UC207: Link Materials to Ideas]
        UC208[UC208: Access Materials]
        UC209[UC209: Track Material Usage]
    end

    %% Student Operations Use Cases
    subgraph STUDENT [Student Academic Operations]
        UC301[UC301: Browse Courses]
        UC302[UC302: Course Enrollment]
        UC303[UC303: View Progress]
        UC304[UC304: Access Content]
        UC305[UC305: Study Materials]
        UC306[UC306: Track Performance]
        UC307[UC307: View Dashboard]
        UC308[UC308: Submit Feedback]
    end

    %% Question Bank Use Cases
    subgraph QUESTIONS [Question Bank Management]
        UC401[UC401: Create Questions]
        UC402[UC402: Edit Questions]
        UC403[UC403: Manage Choices]
        UC404[UC404: Set Difficulty]
        UC405[UC405: Link to Course Ideas]
        UC406[UC406: Add Explanations]
        UC407[UC407: Manage Question Media]
        UC408[UC408: Version Control]
    end

    %% Online Exam Use Cases
    subgraph ONLINE_EXAM [Online Examination System]
        UC501[UC501: Create Online Exam]
        UC502[UC502: Configure Exam]
        UC503[UC503: Set Time Limits]
        UC504[UC504: Manage Attempts]
        UC505[UC505: Take Exam]
        UC506[UC506: Submit Answers]
        UC507[UC507: Review Results]
        UC508[UC508: Flag Questions]
        UC509[UC509: Finish Exam]
        UC510[UC510: View Exam History]
    end

    %% Offline Exam Use Cases
    subgraph OFFLINE_EXAM [Offline Examination System]
        UC601[UC601: Create Offline Exam]
        UC602[UC602: Generate Models]
        UC603[UC603: Select Questions]
        UC604[UC604: Import Grades]
        UC605[UC605: Manage Answer Sheets]
        UC606[UC606: Process Answers]
        UC607[UC607: Calculate Grades]
    end

    %% AI Use Cases
    subgraph AI_ML [AI & Machine Learning]
        UC701[UC701: Identify Weaknesses]
        UC702[UC702: Generate Quiz Recommendations]
        UC703[UC703: Personalize Content]
        UC704[UC704: Analyze Performance]
        UC705[UC705: Predict Outcomes]
        UC706[UC706: Adapt Difficulty]
        UC707[UC707: Generate Insights]
        UC708[UC708: Train Models]
    end

    %% Analytics Use Cases
    subgraph ANALYTICS [Analytics & Reporting]
        UC801[UC801: View Dashboard]
        UC802[UC802: Generate Reports]
        UC803[UC803: Course Analytics]
        UC804[UC804: Exam Statistics]
        UC805[UC805: Monitor Progress]
        UC806[UC806: View Patterns]
        UC807[UC807: Track Engagement]
        UC808[UC808: Export Data]
    end

    %% System Admin Use Cases
    subgraph SYS_ADMIN [System Administration]
        UC901[UC901: User Management]
        UC902[UC902: System Configuration]
        UC903[UC903: Permission Management]
        UC904[UC904: Health Monitoring]
        UC905[UC905: Storage Management]
        UC906[UC906: Translation Management]
        UC907[UC907: Backup Operations]
    end

    %% Tenant Management Use Cases
    subgraph TENANT [Multi-Tenant Management]
        UC1001[UC1001: Create Tenant]
        UC1002[UC1002: Configure Tenant]
        UC1003[UC1003: Manage Tenant Users]
        UC1004[UC1004: Set Domains]
        UC1005[UC1005: Data Management]
        UC1006[UC1006: Monitor Usage]
        UC1007[UC1007: Resource Allocation]
    end

    %% External Integration Use Cases
    subgraph INTEGRATION [External Integration]
        UC1101[UC1101: Webhook Notifications]
        UC1102[UC1102: Data Import/Export]
        UC1103[UC1103: Media Processing]
        UC1104[UC1104: Email Service]
        UC1105[UC1105: SMS Service]
        UC1106[UC1106: Third-party Auth]
        UC1107[UC1107: API Management]
    end

    %% Student Relationships
    Student --> UC001
    Student --> UC002
    Student --> UC003
    Student --> UC004
    Student --> UC005
    Student --> UC301
    Student --> UC302
    Student --> UC303
    Student --> UC304
    Student --> UC305
    Student --> UC306
    Student --> UC307
    Student --> UC308
    Student --> UC208
    Student --> UC505
    Student --> UC506
    Student --> UC507
    Student --> UC508
    Student --> UC509
    Student --> UC510
    Student --> UC801

    %% Instructor Relationships
    Instructor --> UC001
    Instructor --> UC005
    Instructor --> UC107
    Instructor --> UC201
    Instructor --> UC202
    Instructor --> UC203
    Instructor --> UC204
    Instructor --> UC205
    Instructor --> UC206
    Instructor --> UC207
    Instructor --> UC401
    Instructor --> UC402
    Instructor --> UC403
    Instructor --> UC404
    Instructor --> UC405
    Instructor --> UC406
    Instructor --> UC407
    Instructor --> UC408
    Instructor --> UC501
    Instructor --> UC502
    Instructor --> UC503
    Instructor --> UC504
    Instructor --> UC601
    Instructor --> UC602
    Instructor --> UC603
    Instructor --> UC604
    Instructor --> UC605
    Instructor --> UC606
    Instructor --> UC607
    Instructor --> UC801
    Instructor --> UC802
    Instructor --> UC803
    Instructor --> UC804
    Instructor --> UC805

    %% Moderator Relationships
    Moderator --> UC001
    Moderator --> UC005
    Moderator --> UC101
    Moderator --> UC102
    Moderator --> UC103
    Moderator --> UC104
    Moderator --> UC105
    Moderator --> UC106
    Moderator --> UC107
    Moderator --> UC108
    Moderator --> UC109
    Moderator --> UC901
    Moderator --> UC903
    Moderator --> UC801
    Moderator --> UC802
    Moderator --> UC806
    Moderator --> UC807
    Moderator --> UC808

    %% Central Admin Relationships
    CentralAdmin --> UC001
    CentralAdmin --> UC005
    CentralAdmin --> UC101
    CentralAdmin --> UC102
    CentralAdmin --> UC901
    CentralAdmin --> UC902
    CentralAdmin --> UC903
    CentralAdmin --> UC904
    CentralAdmin --> UC905
    CentralAdmin --> UC906
    CentralAdmin --> UC907
    CentralAdmin --> UC1001
    CentralAdmin --> UC1002
    CentralAdmin --> UC1003
    CentralAdmin --> UC1004
    CentralAdmin --> UC1005
    CentralAdmin --> UC1006
    CentralAdmin --> UC1007
    CentralAdmin --> UC801

    %% AI System Relationships
    AISystem --> UC701
    AISystem --> UC702
    AISystem --> UC703
    AISystem --> UC704
    AISystem --> UC705
    AISystem --> UC706
    AISystem --> UC707
    AISystem --> UC708

    %% External System Relationships
    ExternalSystem --> UC1101
    ExternalSystem --> UC1102
    ExternalSystem --> UC1103
    ExternalSystem --> UC1104
    ExternalSystem --> UC1105
    ExternalSystem --> UC1106
    ExternalSystem --> UC1107

    %% Include Dependencies
    UC505 -.->|includes| UC506
    UC506 -.->|includes| UC509
    UC501 -.->|includes| UC502
    UC401 -.->|includes| UC403
    UC002 -.->|includes| UC003
    UC302 -.->|includes| UC303
    UC701 -.->|includes| UC708
    UC702 -.->|includes| UC704

    %% Extend Dependencies
    UC505 -.->|extends| UC508
    UC801 -.->|extends| UC806
    UC501 -.->|extends| UC702
    UC305 -.->|extends| UC703
    UC307 -.->|extends| UC707

    %% Styling
    classDef actor fill:#2196F3,stroke:#1565C0,stroke-width:2px,color:#fff
    classDef systemActor fill:#FF9800,stroke:#E65100,stroke-width:2px,color:#fff
    classDef useCase fill:#E8F5E8,stroke:#4CAF50,stroke-width:1px,color:#2E7D32

    class Student,Instructor,Moderator,CentralAdmin actor
    class AISystem,ExternalSystem systemActor
    class UC001,UC002,UC003,UC004,UC005,UC006,UC007,UC008,UC101,UC102,UC103,UC104,UC105,UC106,UC107,UC108,UC109,UC201,UC202,UC203,UC204,UC205,UC206,UC207,UC208,UC209,UC301,UC302,UC303,UC304,UC305,UC306,UC307,UC308,UC401,UC402,UC403,UC404,UC405,UC406,UC407,UC408,UC501,UC502,UC503,UC504,UC505,UC506,UC507,UC508,UC509,UC510,UC601,UC602,UC603,UC604,UC605,UC606,UC607,UC701,UC702,UC703,UC704,UC705,UC706,UC707,UC708,UC801,UC802,UC803,UC804,UC805,UC806,UC807,UC808,UC901,UC902,UC903,UC904,UC905,UC906,UC907,UC1001,UC1002,UC1003,UC1004,UC1005,UC1006,UC1007,UC1101,UC1102,UC1103,UC1104,UC1105,UC1106,UC1107 useCase
```